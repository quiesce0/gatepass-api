<?php

namespace App\Jobs;

use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Models\ApprovalStep;
use App\Models\ApprovalToken;
use App\Models\Permit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ExpirePendingApprovalsJob implements ShouldQueue
{
    use Queueable;

    /**
     * Cancel all pending permit requests along with their approval steps and delete expired tokens.
     */
    public function handle(): void
    {
        $now = now();

        DB::transaction(function () use ($now): void {
            $pendingPermitIds = Permit::query()
                ->where('status', PermitStatus::Pending->value)
                ->where('created_at', '<=', $now)
                ->pluck('id');

            if ($pendingPermitIds->isNotEmpty()) {
                ApprovalStep::query()
                    ->whereIn('permit_id', $pendingPermitIds)
                    ->whereIn('status', [
                        ApprovalStatus::Waiting->value,
                        ApprovalStatus::Pending->value,
                    ])
                    ->update([
                        'status' => ApprovalStatus::Cancelled->value,
                        'note' => 'Kedaluwarsa otomatis pada 23:59',
                    ]);

                Permit::query()
                    ->whereIn('id', $pendingPermitIds)
                    ->update([
                        'status' => PermitStatus::Cancelled->value,
                    ]);
            }

            ApprovalToken::query()
                ->whereNull('used_at')
                ->where('expires_at', '<=', $now)
                ->delete();
        });
    }
}
