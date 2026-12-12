<?php

namespace Database\Factories;

use App\Models\LoginAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LoginAttempt> */
class LoginAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            "user_id" => null,
            "identifier" => fake()->numerify("2#####"),
            "ip_address" => fake()->ipv4(),
            "user_agent" => fake()->userAgent(),
            "is_success" => true,
            "failure_reason" => null,
            "attempted_at" => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            "is_success" => false,
            "failure_reason" => "invalid_credentials",
        ]);
    }
}
