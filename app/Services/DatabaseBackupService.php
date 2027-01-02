<?php

namespace App\Services;

use App\Enums\BackupOperation;
use App\Enums\BackupScope;
use App\Enums\BackupStatus;
use App\Jobs\RunDatabaseBackupJob;
use App\Models\BackupRun;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Handles creating, running, compressing, and pruning MySQL database backups.
 */
class DatabaseBackupService
{
    private const KEEP_DAYS = 14;

    /**
     * Queue a new database backup run if no other backup is currently running.
     *
     * Marks stale running records older than one hour as failed before checking
     * for active runs. Returns null when another backup is already in progress
     * or the start lock cannot be acquired.
     */
    public function start(?string $userId): ?BackupRun
    {
        $run = Cache::lock('backup:start', 10)->get(function () use ($userId): ?BackupRun {
            // Clear stuck runs (e.g., killed worker process).
            BackupRun::where('status', BackupStatus::RUNNING)
                ->where('started_at', '<', now()->subHour())
                ->update([
                    'status' => BackupStatus::FAILED,
                    'error_message' => 'Backup timed out or worker terminated unexpectedly.',
                    'finished_at' => now(),
                ]);

            if (BackupRun::where('status', BackupStatus::RUNNING)->exists()) {
                return null;
            }

            $run = BackupRun::create([
                'operation' => BackupOperation::BACKUP,
                'scope' => BackupScope::DATABASE,
                'status' => BackupStatus::RUNNING,
                'triggered_by' => $userId,
                'started_at' => now(),
            ]);

            RunDatabaseBackupJob::dispatch($run->id);

            return $run;
        });

        return $run instanceof BackupRun ? $run : null;
    }

    /**
     * Dump the configured MySQL database, gzip-compress the output, and record metadata.
     *
     * Temporary and partial archive files are removed if the dump or compression fails.
     *
     * @throws ProcessFailedException
     * @throws RuntimeException
     */
    public function run(BackupRun $run): void
    {
        $db = config('database.connections.mysql');
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');

        $name = 'db-'.now()->format('Ymd-His').'-'.Str::random(6).'.sql.gz';
        $target = $disk->path('backups/'.$name);
        $temp = $target.'.tmp';
        $completed = false;

        try {
            Process::timeout(600)
                ->env(['MYSQL_PWD' => (string) $db['password']]) // Keep password out of process arguments.
                ->run(array_values(array_filter([
                    $db['dump_binary'] ?? 'mysqldump',
                    '--host='.$db['host'],
                    '--port='.$db['port'],
                    '--user='.$db['username'],
                    $db['unix_socket'] ? '--socket='.$db['unix_socket'] : null,
                    '--single-transaction',
                    '--quick',
                    '--routines',
                    '--triggers',
                    '--no-tablespaces',
                    '--result-file='.$temp,
                    $db['database'],
                ])))
                ->throw();

            $this->compress($temp, $target);
            $completed = true;
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }

            if (! $completed && is_file($target)) {
                unlink($target);
            }
        }

        $size = filesize($target);
        $checksum = hash_file('sha256', $target);

        if ($size === false || $checksum === false) {
            throw new RuntimeException('Failed to read backup file metadata.');
        }

        $run->update([
            'status' => BackupStatus::SUCCESS,
            'file_name' => $name,
            'file_size_bytes' => $size,
            'checksum_sha256' => $checksum,
            'finished_at' => now(),
        ]);
    }

    /**
     * Delete backup archives older than the retention window and clear their file names.
     */
    public function prune(): void
    {
        BackupRun::whereNotNull('file_name')
            ->where('started_at', '<', now()->subDays(self::KEEP_DAYS))
            ->get()
            ->each(function (BackupRun $run): void {
                Storage::disk('local')->delete('backups/'.$run->file_name);
                $run->update(['file_name' => null]);
            });
    }

    /**
     * Stream-compress a source SQL dump file into a gzip archive.
     *
     * @throws RuntimeException
     */
    private function compress(string $source, string $target): void
    {
        $in = fopen($source, 'rb');
        $out = gzopen($target, 'wb6');

        try {
            if ($in === false || $out === false) {
                throw new RuntimeException('Failed to open backup file.');
            }

            while (! feof($in)) {
                $chunk = fread($in, 1024 * 1024);

                if ($chunk === false || gzwrite($out, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('Failed to compress backup file.');
                }
            }
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException) {
                throw $e;
            }

            throw new RuntimeException('Failed to compress backup file.', previous: $e);
        } finally {
            if (is_resource($in)) {
                fclose($in);
            }

            if (is_resource($out)) {
                gzclose($out);
            }
        }
    }
}
