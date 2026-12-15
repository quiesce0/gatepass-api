<?php

namespace App\Services;

use App\Enums\EmployeeLevel;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeService
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Employee
    {
        return DB::transaction(function () use ($data): Employee {
            $approverIds = $data['approving_department_ids'] ?? [];

            $this->assertCanBeApprover(EmployeeLevel::from($data['level']), $approverIds);

            $employee = Employee::create([
                'national_id' => $data['national_id'],
                'full_name' => $data['full_name'],
                'department_id' => $data['department_id'],
                'level' => $data['level'],
                'is_active' => true,
            ]);

            $employee->approvingDepartments()->sync($approverIds);

            return $employee;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);

            $level = array_key_exists('level', $data) ? EmployeeLevel::from($data['level']) : $employee->level;
            $syncApprovers = array_key_exists('approving_department_ids', $data);
            $approverIds = $syncApprovers
                ? $data['approving_department_ids']
                : $employee->approvingDepartments()->pluck('departments.id')->all();

            $this->assertCanBeApprover($level, $approverIds);

            if (isset($data['department_id']) && $data['department_id'] !== $employee->department_id) {
                if (! Department::query()->whereKey($data['department_id'])->where('is_active', true)->exists()) {
                    $this->fail('department_id', 'Departemen tujuan tidak aktif.');
                }
            }

            if (array_key_exists('is_active', $data) && ! $data['is_active'] && $employee->is_active) {
                $this->assertCanDeactivate($employee, $approverIds);
            }

            $employee->fill(array_intersect_key(
                $data,
                array_flip(['national_id', 'full_name', 'department_id', 'level', 'is_active']),
            ))->save();

            if ($syncApprovers) {
                $employee->approvingDepartments()->sync($approverIds);
            }

            return $employee;
        });
    }

    /** Deletes an unused employee, otherwise deactivates it. */
    public function destroy(Employee $employee): bool
    {
        return DB::transaction(function () use ($employee): bool {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);

            $used = $locked->user()->exists()
                || DB::table('permits')->where('requester_id', $locked->id)->exists()
                || DB::table('permit_participants')->where('employee_id', $locked->id)->exists();

            if ($used) {
                if ($locked->is_active) {
                    $this->assertCanDeactivate($locked, $locked->approvingDepartments()->pluck('departments.id')->all());
                    $locked->update(['is_active' => false]);
                }

                return false;
            }

            $locked->approvingDepartments()->detach();
            $locked->delete();

            return true;
        });
    }

    /** @param list<string> $departmentIds */
    private function assertCanBeApprover(EmployeeLevel $level, array $departmentIds): void
    {
        if (! $level->canApprove() && $departmentIds !== []) {
            $this->fail('approving_department_ids', 'Staff tidak dapat menjadi atasan departemen.');
        }
    }

    /** @param list<string> $approverIds */
    private function assertCanDeactivate(Employee $employee, array $approverIds): void
    {
        if ($employee->user()->where('is_active', true)->exists()) {
            $this->fail('is_active', 'Karyawan masih memiliki akun aktif. Nonaktifkan akunnya terlebih dahulu.');
        }

        if ($approverIds !== []) {
            $this->fail('is_active', 'Karyawan masih menjadi atasan departemen. Cabut status atasan terlebih dahulu.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
