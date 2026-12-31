<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_number' => fake()->unique()->numerify('2#####'),
            'full_name' => fake()->name(),
            'department_id' => fn () => Department::where('name', 'Production')->value('id'),
            'level' => 'STAFF',
            'is_active' => true,
        ];
    }

    public function inDepartment(string $name): static
    {
        return $this->state(fn (): array => [
            'department_id' => Department::where('name', $name)->value('id'),
        ]);
    }
}
