<?php

namespace Database\Factories;

use App\Enums\ExitCategory;
use App\Enums\ExitType;
use App\Enums\PermitType;
use App\Models\EmployeePermit;
use App\Models\Permit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmployeePermit> */
class EmployeePermitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_id' => Permit::factory()->employee(),
            'permit_type' => PermitType::Employee,
            'exit_type' => ExitType::Temporary,
            'category' => ExitCategory::Duty,
        ];
    }
}
