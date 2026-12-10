<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()
            ->admin()
            ->create([
                "full_name" => "Administrator",
                "email" => "admin@example.com",
            ]);

        User::factory()
            ->employee("Production")
            ->create([
                "full_name" => "Employee Staff A",
                "email" => "employee@example.com",
            ]);

        User::factory()->count(5)->employee()->create();

        User::factory()
            ->security()
            ->create([
                "full_name" => "Security Commander",
                "email" => "security@example.com",
            ]);

        User::factory()
            ->hr()
            ->create([
                "full_name" => "HR Staff A",
                "email" => "hr@example.com",
            ]);

        User::factory()
            ->supervisor()
            ->create([
                "full_name" => "Operational Supervisor",
                "email" => "supervisor@example.com",
            ]);

        User::factory()->count(2)->hr()->create();
    }
}
