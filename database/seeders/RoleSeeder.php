<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        DB::table("roles")->upsert(
            [
                ["id" => (string) str()->uuid7(), "code" => "admin", "name" => "Administrator"],
                ["id" => (string) str()->uuid7(), "code" => "security", "name" => "Security"],
                ["id" => (string) str()->uuid7(), "code" => "personalia", "name" => "Personalia"],
                ["id" => (string) str()->uuid7(), "code" => "supervisor", "name" => "Supervisor"],
            ],
            ["code"],
            ["name"],
        );
    }
}
