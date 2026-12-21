<?php

namespace Database\Seeders;

use App\Enums\RoleCode;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->account('100001', 'Administrator', 'IT', 'admin@example.com', [RoleCode::ADMIN]);
        $this->account('100002', 'Budi Santoso', 'Production', 'budi.santoso@example.com');
        $this->account('100003', 'Hendra Wijaya', 'Security', 'hendra.wijaya@example.com', [RoleCode::SECURITY]);
        $this->account('100004', 'Anisa Rahmawati', 'HCB', 'anisa.rahmawati@example.com', [RoleCode::HR]);
        $this->account('100005', 'Dedi Kurniawan', 'Production', 'dedi.kurniawan@example.com', level: 'SUPERVISOR');
        $this->account('100006', 'Siti Nurhaliza', 'Production', 'siti.nurhaliza@example.com', level: 'MANAGER');

        $this->employee('100007', 'Rizky Pratama', 'Production');
        $this->employee('100008', 'Dimas Saputra', 'Production');
        $this->employee('100009', 'Putri Amelia', 'HCB');
        $this->employee('100010', 'Andi Setiawan', 'Security');
        $this->employee('100011', 'Maya Sari', 'Production');
        $this->employee('100012', 'Fajar Nugroho', 'IT');
        $this->employee('100013', 'Rina Marlina', 'HCB');
        $this->employee('100014', 'Agus Salim', 'Production');
        $this->employee('100015', 'Dewi Lestari', 'Production');
        $this->employee('100016', 'Eko Prasetyo', 'Security');

        if ($admin->wasRecentlyCreated) {
            Employee::factory()->count(20)->create();

            User::factory()->count(5)->create();

            User::factory()
                ->count(2)
                ->withRoles(RoleCode::HR->value)
                ->state([
                    'employee_id' => Employee::factory()->inDepartment('HCB'),
                ])
                ->create();
        }

        $this->assignProductionApprovers();
    }

    /**
     * Staff Production -> Dedi (Supervisor) -> Siti (Manager).
     * Karyawan di departemen lain belum punya atasan; atur lewat menu Karyawan.
     */
    private function assignProductionApprovers(): void
    {
        $manager = Employee::where('employee_number', '100006')->firstOrFail();
        $supervisor = Employee::where('employee_number', '100005')->firstOrFail();

        $supervisor->approvers()->syncWithoutDetaching([$manager->id]);

        Employee::query()
            ->whereRelation('department', 'name', 'Production')
            ->where('level', 'STAFF')
            ->each(fn (Employee $employee) => $employee->approvers()->syncWithoutDetaching([$supervisor->id]));
    }

    private function employee(
        string $employeeNumber,
        string $name,
        string $department,
    ): Employee {
        return Employee::firstOrCreate(
            ['employee_number' => $employeeNumber],
            [
                'full_name' => $name,
                'department_id' => Department::where('name', $department)->firstOrFail()->id,
                'level' => 'STAFF',
                'is_active' => true,
            ],
        );
    }

    /** @param list<RoleCode> $roles */
    private function account(
        string $employeeNumber,
        string $name,
        string $department,
        string $email,
        array $roles = [],
        string $level = 'STAFF',
    ): User {
        $employee = Employee::firstOrCreate(
            ['employee_number' => $employeeNumber],
            [
                'full_name' => $name,
                'department_id' => Department::where('name', $department)->firstOrFail()->id,
                'level' => $level,
                'is_active' => true,
            ],
        );

        return $employee->user()->first() ?? User::factory()
            ->withRoles(...array_column($roles, 'value'))
            ->create([
                'employee_id' => $employee->id,
                'email' => $email,
            ]);
    }
}
