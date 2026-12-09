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
            ->security()
            ->create([
                "full_name" => "Security Commander",
                "email" => "security@example.com",
            ]);

        User::factory()
            ->warehouse()
            ->create([
                "full_name" => "Warehouse Staff A",
                "email" => "warehouse@example.com",
            ]);

        User::factory()
            ->supervisor()
            ->create([
                "full_name" => "Operational Supervisor",
                "email" => "supervisor@example.com",
            ]);

        User::factory()->count(2)->warehouse()->create();
    }
}
