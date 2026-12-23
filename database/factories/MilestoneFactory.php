<?php

namespace Database\Factories;

use App\Domains\Milestones\Data\MilestoneType;
use App\Models\Milestone;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'display_name' => fake()->words(3, asText: true),
            'unicode_icon' => '⌚',
            'type' => MilestoneType::ACCOUNT_AGE,
            'threshold' => fake()->unique()->numberBetween(1, 100),
        ];
    }
}
