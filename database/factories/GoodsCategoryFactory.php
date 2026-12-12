<?php

namespace Database\Factories;

use App\Models\GoodsCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GoodsCategory> */
class GoodsCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            "name" => fake()->unique()->words(2, true),
            "description" => fake()->sentence(),
            "default_color" => fake()->hexColor(),
            "custom_color" => null,
            "requires_vehicle" => false,
            "sort_order" => fake()->numberBetween(1, 100),
            "is_active" => true,
        ];
    }

    public function requiresVehicle(): static
    {
        return $this->state(fn (): array => [
            "requires_vehicle" => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            "is_active" => false,
        ]);
    }
}
