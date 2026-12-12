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
        $admin = $this->account("100001", "Administrator", "IT", "admin@example.com", [RoleCode::ADMIN]);
        $this->account("100002", "Employee Staff A", "Production", "employee@example.com");
        $this->account("100003", "Security Commander", "Security", "security@example.com", [RoleCode::SECURITY]);
        $this->account("100004", "HR Staff A", "Personalia", "hr@example.com", [RoleCode::HR]);
        $this->account("100005", "Operational Supervisor", "Production", "supervisor@example.com", level: "SUPERVISOR");
        $this->account("100006", "Production Manager", "Production", "manager@example.com", level: "MANAGER");

        if ($admin->wasRecentlyCreated) {
            User::factory()->count(5)->create();

            User::factory()
                ->count(2)
                ->withRoles(RoleCode::HR->value)
                ->state(["employee_id" => Employee::factory()->inDepartment("Personalia")])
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
        string $level = "STAFF",
    ): User {
        $employee = Employee::firstOrCreate(["national_id" => $nationalId], [
            "full_name" => $name,
            "department_id" => Department::where("name", $department)->firstOrFail()->id,
            "level" => $level,
            "is_active" => true,
        ]);

        if ($level !== "STAFF") {
            DB::table("department_approvers")->insertOrIgnore([
                "department_id" => $employee->department_id,
                "employee_id" => $employee->id,
            ]);
        }

        return $employee->user()->first() ?? User::factory()
            ->withRoles(...array_column($roles, "value"))
            ->create(["employee_id" => $employee->id, "email" => $email]);
    }
}
