<?php

namespace App\Jobs;

use App\Enums\BackupStatus;
use App\Models\BackupRun;
use App\Services\DatabaseBackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class RunDatabaseBackupJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(public readonly string $runId) {}

    /**
     * Execute the backup and prune archives past the retention period.
     */
    public function handle(DatabaseBackupService $backups): void
    {
        $backups->run(BackupRun::findOrFail($this->runId));
        $backups->prune();
    }

    /**
     * Mark the backup run as failed if the job terminates with an error.
     */
    public function failed(?Throwable $e): void
    {
        BackupRun::whereKey($this->runId)
            ->where('status', BackupStatus::RUNNING)
            ->update([
                'status' => BackupStatus::FAILED,
                'error_message' => Str::limit($e?->getMessage() ?? 'Unknown error', 490),
                'finished_at' => now(),
            ]);
    }
}
