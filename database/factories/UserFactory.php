<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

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
            "role_id" => fn() => $this->resolveRoleId("employee"),
            "department_id" => null,
            "is_active" => true,
            "remember_token" => null,
            "password_changed_at" => null,
            "last_login_at" => null,
        ];
    }

    private function resolveRoleId(string $code): string|int
    {
        $roleId = DB::table("roles")->where("code", $code)->value("id");

        if (! $roleId) {
            throw new RuntimeException("Role dengan code '{$code}' tidak ditemukan di tabel roles. Pastikan RoleSeeder sudah dijalankan.");
        }

        return $roleId;
    }

    private function role(string $code, ?string $department = null): static
    {
        return $this->state(
            fn() => [
                "role_id" => $this->resolveRoleId($code),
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

    public function hr(): static
    {
        return $this->role("hr", "Personalia");
    }

    public function supervisor(): static
    {
        return $this->role("supervisor", "Management");
    }

    public function employee(?string $department = "Production"): static
    {
        return $this->role("employee", $department);
    }

    public function inactive(): static
    {
        return $this->state(fn() => ["is_active" => false]);
    }
}
