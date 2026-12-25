<?php

namespace Database\Factories;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerLoadout;

/**
 * @extends Factory<MinecraftPlayerLoadout>
 */
class MinecraftPlayerLoadoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'player_id' => MinecraftPlayer::factory(),
            'cosmetic_ids' => ['trail.flame'],
            'changed_at' => now(),
        ];
    }
}
