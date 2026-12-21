<?php

namespace App\Services;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Enums\EmployeeLevel;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat yang menentukan tahap persetujuan. Dipakai oleh pratinjau di form
 * dan oleh pengajuan sungguhan, sehingga keduanya tidak mungkin berbeda.
 */
class ApprovalPlanner
{
    public function __construct(private readonly PermitAccess $access) {}

    /**
     * @return list<array{step_no: int, stage: ApprovalStage, status: ApprovalStatus, approvers: Collection<int, Employee>, note: ?string, decided_by: ?string}>
     */
    public function plan(Employee $requester, User $creator): array
    {
        $approvers = $requester->approvers()->where('employees.is_active', true)->get();

        $department = match (true) {
            $requester->level === EmployeeLevel::MANAGER => $this->step(1, ApprovalStage::Department, ApprovalStatus::Skipped),

            $requester->self_approve && $creator->employee_id === $requester->id => $this->step(
                1,
                ApprovalStage::Department,
                ApprovalStatus::Approved,
                note: 'Persetujuan sendiri (otomatis)',
                decidedBy: $creator->id,
            ),

            // Admin boleh mengajukan tanpa atasan; tahap ini lalu hanya dapat diselesaikan lewat override admin lain.
            $approvers->isEmpty() && $this->access->isAdmin($creator) => $this->step(1, ApprovalStage::Department, ApprovalStatus::Pending),

            $approvers->isEmpty() => throw ValidationException::withMessages([
                'requester_id' => ['Atasan belum diatur, hubungi HR.'],
            ]),

            $approvers->contains('id', $creator->employee_id) => $this->step(
                1,
                ApprovalStage::Department,
                ApprovalStatus::Approved,
                approvers: $approvers,
                note: 'Disetujui otomatis: pembuat adalah atasan pemohon',
                decidedBy: $creator->id,
            ),

            default => $this->step(1, ApprovalStage::Department, ApprovalStatus::Pending, approvers: $approvers),
        };

        $hrStatus = in_array($department['status'], [ApprovalStatus::Approved, ApprovalStatus::Skipped], true)
            ? ApprovalStatus::Pending
            : ApprovalStatus::Waiting;

        return [$department, $this->step(2, ApprovalStage::Hr, $hrStatus)];
    }

    /**
     * @param  Collection<int, Employee>|null  $approvers
     * @return array{step_no: int, stage: ApprovalStage, status: ApprovalStatus, approvers: Collection<int, Employee>, note: ?string, decided_by: ?string}
     */
    private function step(
        int $stepNo,
        ApprovalStage $stage,
        ApprovalStatus $status,
        ?Collection $approvers = null,
        ?string $note = null,
        ?string $decidedBy = null,
    ): array {
        return [
            'step_no' => $stepNo,
            'stage' => $stage,
            'status' => $status,
            'approvers' => $approvers ?? new Collection,
            'note' => $note,
            'decided_by' => $decidedBy,
        ];
    }
}
