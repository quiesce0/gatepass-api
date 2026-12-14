<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Permission> */
class PermissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(1).'.'.fake()->unique()->slug(1),
        ];
    }
}
