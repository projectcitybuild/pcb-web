<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsOn = Carbon::parse(fake()->date());

        return [
            'title' => fake()->words(3, asText: true),
            'description' => null,
            'starts_on' => $startsOn,
            'ends_on' => $startsOn->copy()->addWeek(),
        ];
    }
}
