<?php

namespace App\Jobs;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\RoleCode;
use App\Mail\ApprovalRequestMail;
use App\Models\ApprovalStep;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendApprovalRequestEmailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $stepId) {}

    public function handle(): void
    {
        $step = ApprovalStep::query()
            ->with([
                'permit.requester',
                'permit.department',
                'permit.items',
                'permit.goodsPermit.category',
                'approvers',
            ])
            ->find($this->stepId);

        if ($step === null || $step->status !== ApprovalStatus::Pending || $step->permit === null) {
            return;
        }

        $recipients = $this->resolveRecipients($step);

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new ApprovalRequestMail($step->permit, $step));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** @return list<string> */
    private function resolveRecipients(ApprovalStep $step): array
    {
        if ($step->stage === ApprovalStage::Hr) {
            return User::query()
                ->whereNotNull('email')
                ->whereHas('roles', fn ($q) => $q->where('code', RoleCode::HR->value))
                ->pluck('email')
                ->unique()
                ->values()
                ->all();
        }

        $approverEmployeeIds = $step->approvers->pluck('id')->all();

        if ($approverEmployeeIds === []) {
            return [];
        }

        return User::query()
            ->whereIn('employee_id', $approverEmployeeIds)
            ->whereNotNull('email')
            ->pluck('email')
            ->unique()
            ->values()
            ->all();
    }
}
