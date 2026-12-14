<?php

namespace Database\Factories;

use App\Enums\PermitStatus;
use App\Enums\PermitType;
use App\Models\Employee;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Permit> */
class PermitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_no' => fake()->unique()->numerify('TEST/######'),
            'permit_type' => PermitType::Goods,
            'requester_id' => Employee::factory(),
            'department_id' => fn (array $attributes) => Employee::findOrFail($attributes['requester_id'])->department_id,
            'created_by' => fn (array $attributes) => User::where('employee_id', $attributes['requester_id'])->value('id')
                ?? User::factory()->create(['employee_id' => $attributes['requester_id']])->id,
            'purpose' => fake()->sentence(),
            'planned_out_at' => now()->addHour(),
            'planned_return_at' => null,
            'status' => PermitStatus::Pending,
            'verify_token' => Str::random(43),
        ];
    }

    public function employee(): static
    {
        return $this->state(fn (): array => [
            'permit_type' => PermitType::Employee,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => PermitStatus::Approved,
        ]);
    }
}
