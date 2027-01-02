<?php

namespace App\Http\Controllers\Api\System;

use App\Enums\BackupStatus;
use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Services\DatabaseBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(BackupRun::orderByDesc('started_at')->paginate(25));
    }

    public function store(Request $request, DatabaseBackupService $backups): JsonResponse
    {
        $run = $backups->start($request->user()->id);

        abort_if($run === null, 409, 'Backup lain masih berjalan.');

        return response()->json(['data' => $run], 202);
    }

    public function download(Request $request, BackupRun $backup): StreamedResponse
    {
        $path = 'backups/' . $backup->file_name;

        abort_unless(
            $backup->status === BackupStatus::SUCCESS
                && $backup->file_name
                && Storage::disk('local')->exists($path),
            404,
        );

        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'actor_id' => $request->user()->id,
            'action' => 'backup.download',
            'entity_type' => 'backup_run',
            'entity_id' => $backup->id,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($path, $backup->file_name);
    }
}
    
