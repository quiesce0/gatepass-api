<?php

namespace Database\Factories;

use App\Enums\OwnershipStatus;
use App\Enums\PermitType;
use App\Models\GoodsCategory;
use App\Models\GoodsPermit;
use App\Models\Permit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoodsPermit> */
class GoodsPermitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_id' => Permit::factory(),
            'permit_type' => PermitType::Goods,
            'category_id' => GoodsCategory::factory(),
            'ownership_status' => OwnershipStatus::None,
            'borrow_note' => null,
            'vehicle_plate_no' => null,
            'vehicle_driver' => null,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn (): array => [
            'ownership_status' => OwnershipStatus::Borrowed,
            'borrow_note' => 'Dipinjam selama 1 minggu',
        ]);
    }

    public function withVehicle(): static
    {
        return $this->state(fn (): array => [
            'category_id' => GoodsCategory::factory()->requiresVehicle(),
            'vehicle_plate_no' => fake()->bothify('B #### ??'),
            'vehicle_driver' => fake()->name(),
        ]);
    }
}
