<?php

namespace Database\Factories;

use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Carbon\CarbonImmutable;

class PlayerOpElevationFactory extends Factory
{
    protected $model = PlayerOpElevation::class;

    public function definition()
    {
        // Starts at least a day ago so a default elevation has always ended.
        $startedAt = CarbonImmutable::instance($this->faker->dateTimeBetween('-1 year', '-1 day'));
        $endedAt = $startedAt->addHours(3);

        return [
            'player_id' => MinecraftPlayer::factory()->create()->id,
            'reason' => $this->faker->sentence(),
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ];
    }

    public function active(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'started_at' => now()->subtract(1, 'minute'),
                'ended_at' => now()->addYears(10),
            ];
        });
    }

    public function ended(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'started_at' => now()->subDay()->subHours(3),
                'ended_at' => now()->subDay(),
            ];
        });
    }
}
