<?php

namespace Database\Factories;

use App\Models\Employee;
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
            "employee_id" => Employee::factory(),
            "email" => $this->faker->unique()->safeEmail(),
            "password" => (static::$password ??= Hash::make("password")),
            "is_active" => true,
            "remember_token" => null,
            "password_changed_at" => null,
            "last_login_at" => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn(User $user) => $this->attachRole($user, "employee"));
    }

    public function withRoles(string ...$codes): static
    {
        return $this->afterCreating(function (User $user) use ($codes): void {
            foreach ($codes as $code) {
                $this->attachRole($user, $code);
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn() => ["is_active" => false]);
    }

    private function attachRole(User $user, string $code): void
    {
        $roleId = DB::table("roles")->where("code", $code)->value("id")
            ?? throw new RuntimeException("Role '{$code}' tidak ditemukan. Jalankan RoleSeeder dulu.");

        DB::table("user_roles")->insertOrIgnore(["user_id" => $user->id, "role_id" => $roleId]);
    }
}
