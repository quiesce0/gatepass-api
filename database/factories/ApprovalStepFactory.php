<?php

namespace Database\Factories;

use App\Enums\ApprovalStage;
use App\Enums\ApprovalStatus;
use App\Models\ApprovalStep;
use App\Models\Permit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ApprovalStep> */
class ApprovalStepFactory extends Factory
{
    public function definition(): array
    {
        return [
            'permit_id' => Permit::factory(),
            'step_no' => 1,
            'stage' => ApprovalStage::Department,
            'status' => ApprovalStatus::Pending,
            'decided_by' => null,
            'decided_at' => null,
            'note' => null,
            'is_override' => false,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => ApprovalStatus::Pending,
        ]);
    }

    public function waiting(): static
    {
        return $this->state(fn (): array => [
            'status' => ApprovalStatus::Waiting,
        ]);
    }

    public function hr(): static
    {
        return $this->state(fn (): array => [
            'step_no' => 2,
            'stage' => ApprovalStage::Hr,
            'status' => ApprovalStatus::Waiting,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn (): array => [
            'status' => ApprovalStatus::Approved,
            'decided_by' => User::factory(),
            'decided_at' => now(),
        ]);
    }
}
