<?php

namespace Database\Factories;

use App\Domains\Perks\Data\PerkStacking;
use App\Models\Perk;

/**
 * @extends Factory<Perk>
 */
class PerkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, asText: true),
            'additional_homes' => 0,
            'stacking' => PerkStacking::EXTEND,
        ];
    }

    public function stackable(): static
    {
        return $this->state(['stacking' => PerkStacking::STACK]);
    }
}
