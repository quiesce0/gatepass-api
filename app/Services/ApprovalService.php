<?php

namespace App\Services;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\PermitStatus;
use App\Models\ApprovalStep;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(private readonly PermitAccess $access) {}

    /**
     * Izin yang menunggu keputusan $user. $override = tahap atasan milik orang lain.
     *
     * @return Builder<Permit>
     */
    public function inbox(User $user, bool $override = false): Builder
    {
        $employeeId = $user->employee_id;
        $canFinal = $this->access->can($user, 'permit.approve_final');
        $mine = fn (Builder $approver) => $approver->whereKey($employeeId);

        return Permit::query()
            ->where('status', PermitStatus::Pending->value)
            ->where('requester_id', '!=', $employeeId)
            ->whereHas('approvalSteps', function (Builder $step) use ($override, $canFinal, $mine): void {
                $step->where('status', ApprovalStatus::Pending->value);

                if ($override) {
                    $step->where('stage', ApprovalStage::Department->value)
                        ->whereDoesntHave('approvers', $mine);

                    return;
                }

                $step->where(function (Builder $scope) use ($canFinal, $mine): void {
                    $scope->where(fn (Builder $department) => $department
                        ->where('stage', ApprovalStage::Department->value)
                        ->whereHas('approvers', $mine));

                    if ($canFinal) {
                        $scope->orWhere('stage', ApprovalStage::Hr->value);
                    }
                });
            });
    }

    /**
     * Keputusan yang boleh diambil $user saat ini, atau null.
     *
     * @return array{step_no: int, is_override: bool}|null
     */
    public function decisionFor(Permit $permit, User $user): ?array
    {
        if ($permit->status !== PermitStatus::Pending || $permit->requester_id === $user->employee_id) {
            return null;
        }

        $step = $permit->approvalSteps()->where('status', ApprovalStatus::Pending->value)->first();

        if ($step === null) {
            return null;
        }

        if ($this->hasAuthority($step, $user)) {
            return ['step_no' => (int) $step->step_no, 'is_override' => false];
        }

        return $this->access->can($user, 'permit.override')
            ? ['step_no' => (int) $step->step_no, 'is_override' => true]
            : null;
    }

    public function decide(Permit $permit, User $actor, int $stepNo, bool $approve, ?string $note, ?string $ip): Permit
    {
        return DB::transaction(function () use ($permit, $actor, $stepNo, $approve, $note, $ip): Permit {
            $locked = Permit::query()->lockForUpdate()->findOrFail($permit->id);

            if ($locked->status !== PermitStatus::Pending) {
                $this->fail('permit', 'Izin ini sudah tidak menunggu persetujuan.');
            }

            if ($locked->requester_id === $actor->employee_id) {
                $this->fail('permit', 'Anda tidak boleh memutuskan izin Anda sendiri.');
            }

            $decision = $this->decisionFor($locked, $actor);

            if ($decision === null) {
                $this->fail('permit', 'Anda tidak berwenang memutuskan tahap ini.');
            }

            if ($decision['step_no'] !== $stepNo) {
                $this->fail('step_no', 'Tahap persetujuan sudah berubah, muat ulang halaman.');
            }

            if ($note === null && $decision['is_override']) {
                $this->fail('note', 'Alasan override wajib diisi.');
            }

            if ($note === null && ! $approve) {
                $this->fail('note', 'Alasan penolakan wajib diisi.');
            }

            $step = $locked->approvalSteps()->where('step_no', $stepNo)->firstOrFail();
            $status = $approve ? ApprovalStatus::Approved : ApprovalStatus::Rejected;

            $step->forceFill([
                'status' => $status,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'note' => $note,
                'is_override' => $decision['is_override'],
            ])->save();

            if ($approve) {
                $next = $locked->approvalSteps()
                    ->where('status', ApprovalStatus::Waiting->value)
                    ->orderBy('step_no')
                    ->first();

                if ($next === null) {
                    $locked->update(['status' => PermitStatus::Approved]);
                } else {
                    $next->forceFill(['status' => ApprovalStatus::Pending])->save();
                }
            } else {
                $locked->approvalSteps()
                    ->where('status', ApprovalStatus::Waiting->value)
                    ->update(['status' => ApprovalStatus::Cancelled->value]);

                $locked->update(['status' => PermitStatus::Rejected]);
            }

            if ($decision['is_override']) {
                $this->audit($actor, $step, $status, $note, $ip);
            }

            return $locked;
        });
    }

    private function hasAuthority(ApprovalStep $step, User $user): bool
    {
        if ($step->stage === ApprovalStage::Hr) {
            return $this->access->can($user, 'permit.approve_final');
        }

        return $step->approvers()->whereKey($user->employee_id)->exists();
    }

    private function audit(User $actor, ApprovalStep $step, ApprovalStatus $status, ?string $note, ?string $ip): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'actor_id' => $actor->id,
            'action' => 'permit.override',
            'entity_type' => 'approval_step',
            'entity_id' => $step->id,
            'old_values' => json_encode(['status' => ApprovalStatus::Pending->value]),
            'new_values' => json_encode(['status' => $status->value, 'note' => $note]),
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
