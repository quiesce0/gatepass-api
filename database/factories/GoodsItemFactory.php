<?php

namespace Database\Factories;

use App\Models\GoodsItem;
use App\Models\Permit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoodsItem> */
class GoodsItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_id' => Permit::factory(),
            'item_name' => fake()->words(2, true),
            'qty' => fake()->numberBetween(1, 10).' pcs',
            'sort_order' => 1,
        ];
    }
}
