<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $names = ["IT", "Security", "Warehouse", "Management", "Personalia", "Production"];

        DB::table("departments")->upsert(
            array_map(fn(string $name) => ["id" => (string) str()->uuid7(), "name" => $name], $names),
            ["name"],
            ["name"],
        );
    }
}
