<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        DB::table("departments")->upsert(
            [
                ["id" => (string) str()->uuid7(), "name" => "IT"],
                ["id" => (string) str()->uuid7(), "name" => "Security"],
                ["id" => (string) str()->uuid7(), "name" => "Warehouse"],
                ["id" => (string) str()->uuid7(), "name" => "Management"],
            ],
            ["name"],
            ["name"],
        );
    }
}
