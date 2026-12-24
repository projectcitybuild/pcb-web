<?php

namespace Database\Factories;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\MinecraftWorld;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MinecraftPlayerTeleport>
 */
class MinecraftPlayerTeleportFactory extends Factory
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
            'server_id' => Server::factory(),
            ...$this->location('from'),
            ...$this->location('to'),
            'teleported_at' => now(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function location(string $end): array
    {
        return [
            "{$end}_world_id" => MinecraftWorld::factory(),
            "{$end}_world_name" => fake()->word(),
            "{$end}_x" => fake()->randomFloat(2, -5000, 5000),
            "{$end}_y" => fake()->randomFloat(2, -64, 320),
            "{$end}_z" => fake()->randomFloat(2, -5000, 5000),
            "{$end}_pitch" => fake()->randomFloat(1, -90, 90),
            "{$end}_yaw" => fake()->randomFloat(1, -180, 180),
        ];
    }
}
