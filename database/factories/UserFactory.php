<?php

namespace Database\Factories;

use App\Enums\RoleCode;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => null,
            'password_changed_at' => null,
            'last_login_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->withRoles(RoleCode::EMPLOYEE->value);
    }

    public function withRoles(string ...$codes): static
    {
        return $this->afterCreating(function (User $user) use ($codes): void {
            foreach ($codes as $code) {
                $roleId = Role::where('code', $code)->value('id')
                    ?? throw new RuntimeException("Role '{$code}' tidak ditemukan. Jalankan RoleSeeder dulu.");

                $user->roles()->syncWithoutDetaching([$roleId]);
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
