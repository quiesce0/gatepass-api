<?php

namespace Database\Factories;

use App\Enums\GateDirection;
use App\Enums\RoleCode;
use App\Models\GateLog;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GateLog> */
class GateLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_id' => Permit::factory()->approved(),
            'direction' => GateDirection::Out,
            'officer_id' => User::factory()->withRoles(RoleCode::SECURITY->value),
            'logged_at' => now(),
            'note' => null,
        ];
    }

    public function in(): static
    {
        return $this->state(fn (): array => [
            'direction' => GateDirection::In,
        ]);
    }
}
