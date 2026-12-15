<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->account('10000001', 'Administrator', 'IT', 'admin@example.com', [RoleCode::ADMIN]);
        $this->account('10000002', 'Budi Santoso', 'Production', 'budi.santoso@example.com');
        $this->account('10000003', 'Hendra Wijaya', 'Security', 'hendra.wijaya@example.com', [RoleCode::SECURITY]);
        $this->account('10000004', 'Anisa Rahmawati', 'HCB', 'anisa.rahmawati@example.com', [RoleCode::HR]);
        $this->account('10000005', 'Dedi Kurniawan', 'Production', 'dedi.kurniawan@example.com', level: 'SUPERVISOR');
        $this->account('10000006', 'Siti Nurhaliza', 'Production', 'siti.nurhaliza@example.com', level: 'MANAGER');

        if ($admin->wasRecentlyCreated) {
            User::factory()->count(5)->create();

            User::factory()
                ->count(2)
                ->withRoles(RoleCode::HR->value)
                ->state(['employee_id' => Employee::factory()->inDepartment('HCB')])
                ->create();
        }
    }

    /** @param list<RoleCode> $roles */
    private function account(
        string $nationalId,
        string $name,
        string $department,
        string $email,
        array $roles = [],
        string $level = 'STAFF',
    ): User {
        $employee = Employee::firstOrCreate(['national_id' => $nationalId], [
            'full_name' => $name,
            'department_id' => Department::where('name', $department)->firstOrFail()->id,
            'level' => $level,
            'is_active' => true,
        ]);

        if ($level !== 'STAFF') {
            DB::table('department_approvers')->insertOrIgnore([
                'department_id' => $employee->department_id,
                'employee_id' => $employee->id,
            ]);
        }

        return $employee->user()->first() ?? User::factory()
            ->withRoles(...array_column($roles, 'value'))
            ->create(['employee_id' => $employee->id, 'email' => $email]);
    }
}
