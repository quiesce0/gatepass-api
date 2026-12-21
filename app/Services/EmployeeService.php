<?php

namespace App\Services;

use App\Enums\EmployeeLevel;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    public const MAX_APPROVERS = 5;

    /** @param array<string, mixed> $data */
    public function create(array $data): Employee
    {
        return DB::transaction(function () use ($data): Employee {
            $level = EmployeeLevel::from($data['level']);
            $approverIds = $data['approver_ids'] ?? [];
            $selfApprove = (bool) ($data['self_approve'] ?? false);

            $this->assertSelfApprove($level, $selfApprove, $approverIds);
            $this->assertValidApprovers($level, $approverIds, []);

            $employee = Employee::create([
                'employee_number' => $data['employee_number'],
                'full_name' => $data['full_name'],
                'department_id' => $data['department_id'],
                'level' => $data['level'],
                'self_approve' => $selfApprove,
                'is_active' => true,
            ]);

            $employee->approvers()->sync($approverIds);

            return $employee;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);

            $level = array_key_exists('level', $data) ? EmployeeLevel::from($data['level']) : $employee->level;
            $levelChanged = $level !== $employee->level;

            $existingIds = $employee->approvers()->pluck('employees.id')->all();
            $syncApprovers = array_key_exists('approver_ids', $data);
            $approverIds = $syncApprovers ? $data['approver_ids'] : $existingIds;

            $selfApprove = array_key_exists('self_approve', $data)
                ? (bool) $data['self_approve']
                : $employee->self_approve && $level === EmployeeLevel::SUPERVISOR;

            $this->assertSelfApprove($level, $selfApprove, $approverIds);

            if ($syncApprovers || $levelChanged) {
                $this->assertValidApprovers($level, $approverIds, $existingIds);
            }

            if ($levelChanged) {
                $this->assertSubordinatesBelow($employee, $level);
            }

            if (isset($data['department_id']) && $data['department_id'] !== $employee->department_id) {
                if (! Department::query()->whereKey($data['department_id'])->where('is_active', true)->exists()) {
                    $this->fail('department_id', 'Departemen tujuan tidak aktif.');
                }
            }

            if (array_key_exists('is_active', $data) && ! $data['is_active'] && $employee->is_active) {
                $this->assertCanDeactivate($employee);
            }

            $employee->fill([
                ...array_intersect_key(
                    $data,
                    array_flip(['employee_number', 'full_name', 'department_id', 'level', 'is_active']),
                ),
                'self_approve' => $selfApprove,
            ])->save();

            if ($syncApprovers) {
                $employee->approvers()->sync($approverIds);
            }

            return $employee;
        });
    }

    public function destroy(Employee $employee): bool
    {
        return DB::transaction(function () use ($employee): bool {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);

            $used = $locked->user()->exists()
                || DB::table('permits')->where('requester_id', $locked->id)->whereNull('deleted_at')->exists()
                || DB::table('permit_participants')->where('employee_id', $locked->id)->exists()
                || DB::table('approval_step_approvers')->where('employee_id', $locked->id)->exists()
                || DB::table('employee_approvers')->where('approver_id', $locked->id)->exists();

            if ($used) {
                if ($locked->is_active) {
                    $this->assertCanDeactivate($locked);
                    $locked->update(['is_active' => false]);
                }

                return false;
            }

            $locked->approvers()->detach();
            $locked->delete();

            return true;
        });
    }

    /** @param list<string> $approverIds */
    private function assertSelfApprove(EmployeeLevel $level, bool $selfApprove, array $approverIds): void
    {
        if (! $selfApprove) {
            return;
        }

        if ($level !== EmployeeLevel::SUPERVISOR) {
            $this->fail('self_approve', 'Persetujuan sendiri hanya untuk Supervisor.');
        }

        if ($approverIds !== []) {
            $this->fail('self_approve', 'Persetujuan sendiri tidak dapat digabung dengan atasan. Kosongkan atasan terlebih dahulu.');
        }
    }

    /**
     * @param  list<string>  $approverIds
     * @param  list<string>  $existingIds  Atasan yang sudah terpasang; boleh tetap meski kini nonaktif.
     */
    private function assertValidApprovers(EmployeeLevel $level, array $approverIds, array $existingIds): void
    {
        if ($approverIds === []) {
            return;
        }

        if (count($approverIds) > self::MAX_APPROVERS) {
            $this->fail('approver_ids', 'Maksimal ' . self::MAX_APPROVERS . ' atasan per karyawan.');
        }

        if ($level === EmployeeLevel::MANAGER) {
            $this->fail('approver_ids', 'Manager tidak memiliki atasan.');
        }

        $approvers = Employee::query()->whereKey($approverIds)->lockForUpdate()->get();

        if ($approvers->count() !== count($approverIds)) {
            $this->fail('approver_ids', 'Atasan tidak ditemukan.');
        }

        foreach ($approvers as $approver) {
            if ($approver->level->rank() <= $level->rank()) {
                $this->fail('approver_ids', "{$approver->full_name} tidak dapat menjadi atasan karena levelnya tidak lebih tinggi.");
            }

            if (! $approver->is_active && ! in_array($approver->id, $existingIds, true)) {
                $this->fail('approver_ids', "{$approver->full_name} tidak aktif.");
            }
        }
    }

    private function assertSubordinatesBelow(Employee $employee, EmployeeLevel $level): void
    {
        $conflict = $employee->subordinates()->get()->first(
            fn(Employee $subordinate): bool => $subordinate->level->rank() >= $level->rank(),
        );

        if ($conflict !== null) {
            $this->fail('level', "Level tidak dapat diubah karena {$conflict->full_name} masih menjadi bawahan dengan level setara atau lebih tinggi.");
        }
    }

    private function assertCanDeactivate(Employee $employee): void
    {
        if ($employee->user()->where('is_active', true)->exists()) {
            $this->fail('is_active', 'Karyawan masih memiliki akun aktif. Nonaktifkan akunnya terlebih dahulu.');
        }

        $orphaned = DB::table('employee_approvers as ea')
            ->join('employees as e', 'e.id', '=', 'ea.employee_id')
            ->where('ea.approver_id', $employee->id)
            ->where('e.is_active', true)
            ->whereNull('e.deleted_at')
            ->whereNotExists(fn($query) => $query
                ->select(DB::raw(1))
                ->from('employee_approvers as other')
                ->join('employees as o', 'o.id', '=', 'other.approver_id')
                ->whereColumn('other.employee_id', 'ea.employee_id')
                ->where('other.approver_id', '<>', $employee->id)
                ->where('o.is_active', true)
                ->whereNull('o.deleted_at'))
            ->count();

        if ($orphaned > 0) {
            $this->fail('is_active', "Karyawan menjadi satu-satunya atasan aktif bagi {$orphaned} karyawan. Atur ulang atasan mereka terlebih dahulu.");
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
