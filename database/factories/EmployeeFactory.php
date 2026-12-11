<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            "nik" => $this->faker->unique()->numerify("2#####"),
            "full_name" => $this->faker->name(),
            "department_id" => fn() => DB::table("departments")->where("name", "Production")->value("id"),
            "level" => "STAFF",
            "is_active" => true,
        ];
    }

    public function inDepartment(string $name): static
    {
        return $this->state(fn() => [
            "department_id" => DB::table("departments")->where("name", $name)->value("id"),
        ]);
    }
}
