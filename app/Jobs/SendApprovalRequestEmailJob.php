<?php

namespace App\Jobs;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\RoleCode;
use App\Mail\ApprovalRequestMail;
use App\Models\ApprovalStep;
use App\Models\ApprovalToken;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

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

        if ($recipients === []) {
            return;
        }

        $expiresAt = Carbon::parse(
            $step->permit->planned_out_at ?? now()
        )
            ->setTimezone('Asia/Jakarta')
            ->endOfDay()
            ->utc();

        foreach ($recipients as $user) {
            try {
                $token = Str::random(64);

                DB::transaction(function () use ($step, $user, $token, $expiresAt): void {
                    ApprovalToken::query()
                        ->where('step_id', $step->id)
                        ->where('user_id', $user->id)
                        ->delete();

                    ApprovalToken::create([
                        'token_hash' => hash('sha256', $token),
                        'step_id' => $step->id,
                        'user_id' => $user->id,
                        'expires_at' => $expiresAt,
                        'used_at' => null,
                    ]);
                });

                $ctaUrl = rtrim(
                    config('app.frontend_url') ?: config('app.url'),
                    '/'
                ) . '/decide/' . $token;

                Mail::to($user->email)->send(
                    new ApprovalRequestMail(
                        $step->permit,
                        $step,
                        $ctaUrl,
                    )
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * @return list<User>
     */
    private function resolveRecipients(ApprovalStep $step): array
    {
        if ($step->stage === ApprovalStage::Hr) {
            return User::query()
                ->whereNotNull('email')
                ->whereHas('roles', fn($q) => $q->where('code', RoleCode::HR->value))
                ->get()
                ->all();
        }

        $approverEmployeeIds = $step->approvers->pluck('id')->all();

        if ($approverEmployeeIds === []) {
            return [];
        }

        return User::query()
            ->whereIn('employee_id', $approverEmployeeIds)
            ->whereNotNull('email')
            ->get()
            ->all();
    }
}
