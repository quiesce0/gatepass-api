<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            "full_name" => $this->faker->name(),
            "email" => $this->faker->unique()->safeEmail(),
            "password" => (static::$password ??= Hash::make("password")),
            "role_id" => fn() => DB::table("roles")->where("code", "security")->value("id"),
            "department_id" => null,
            "is_active" => true,
            "remember_token" => null,
            "password_changed_at" => null,
            "last_login_at" => null,
        ];
    }

    private function role(string $code, ?string $department = null): static
    {
        return $this->state(
            fn() => [
                "role_id" => DB::table("roles")->where("code", $code)->value("id"),
                "department_id" => $department
                    ? DB::table("departments")->where("name", $department)->value("id")
                    : null,
            ],
        );
    }

    public function admin(): static
    {
        return $this->role("admin", "IT");
    }

    public function security(): static
    {
        return $this->role("security", "Security");
    }

    public function warehouse(): static
    {
        return $this->role("personalia", "Personalia");
    }

    public function supervisor(): static
    {
        return $this->role("supervisor", "Management");
    }

    public function inactive(): static
    {
        return $this->state(fn() => ["is_active" => false]);
    }
}
