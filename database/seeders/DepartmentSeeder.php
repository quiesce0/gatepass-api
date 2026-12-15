<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    private const NAMES = ['IT', 'Security', 'Warehouse', 'Management', 'HCB', 'Production'];

    public function run(): void
    {
        foreach (self::NAMES as $name) {
            Department::firstOrCreate(['name' => $name]);
        }
    }
}
