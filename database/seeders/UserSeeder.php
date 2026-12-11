<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->account("100001", "Administrator", "IT", "admin@example.com", ["admin"]);
        $this->account("100002", "Employee Staff A", "Production", "employee@example.com");
        $this->account("100003", "Security Commander", "Security", "security@example.com", ["security"]);
        $this->account("100004", "HR Staff A", "Personalia", "hr@example.com", ["hr"]);
        $this->account("100005", "Operational Supervisor", "Production", "supervisor@example.com", level: "SUPERVISOR");
        $this->account("100006", "Production Manager", "Production", "manager@example.com", level: "MANAGER");

        User::factory()->count(5)->create();

        User::factory()
            ->count(2)
            ->withRoles("hr")
            ->state(["employee_id" => Employee::factory()->inDepartment("Personalia")])
            ->create();
    }

    /** @param list<string> $roles Role tambahan selain employee */
    private function account(
        string $nik,
        string $name,
        string $department,
        string $email,
        array $roles = [],
        string $level = "STAFF",
    ): void {
        $employee = Employee::factory()
            ->inDepartment($department)
            ->create(["nik" => $nik, "full_name" => $name, "level" => $level]);

        User::factory()
            ->withRoles(...$roles)
            ->create(["employee_id" => $employee->id, "email" => $email]);

        if ($level !== "STAFF") {
            DB::table("department_approvers")->insert([
                "department_id" => $employee->department_id,
                "employee_id" => $employee->id,
            ]);
        }
    }
}
