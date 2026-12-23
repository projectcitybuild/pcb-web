<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Event;
use App\Models\Trophy;

/**
 * @extends Factory<Trophy>
 */
class TrophyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'event_id' => Event::factory(),
            'placement' => fake()->numberBetween(1, 3),
            'awarded_on' => fake()->date(),
        ];
    }
}
