<?php

namespace Database\Factories;

use App\Models\Permit;
use App\Models\PermitAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PermitAttachment> */
class PermitAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            "permit_id" => Permit::factory(),
            "path" => "permits/".fake()->uuid().".jpg",
            "original_name" => fake()->word().".jpg",
            "mime" => "image/jpeg",
            "size_bytes" => fake()->numberBetween(10_000, 2_000_000),
        ];
    }
}
