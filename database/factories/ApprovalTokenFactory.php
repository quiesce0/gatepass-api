<?php

namespace Database\Factories;

use App\Models\ApprovalStep;
use App\Models\ApprovalToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<ApprovalToken> */
class ApprovalTokenFactory extends Factory
{
    public function definition(): array
    {
        return [
            'token_hash' => hash('sha256', Str::random(64)),
            'step_id' => ApprovalStep::factory(),
            'user_id' => User::factory(),
            'expires_at' => now()->setTime(23, 59, 0),
            'used_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}
