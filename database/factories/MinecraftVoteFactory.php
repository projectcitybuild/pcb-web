<?php

namespace Database\Factories;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use Illuminate\Support\Str;

class MinecraftVoteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MinecraftVote::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $votedAt = now()->subMinutes($this->faker->numberBetween(1, 60 * 24));

        return [
            'player_id' => MinecraftPlayer::factory(),
            'event_id' => (string) Str::uuid(),
            'service_name' => $this->faker->randomElement([
                'PlanetMinecraft',
                'MinecraftServers',
                'TopG',
                'Minecraft-MP',
            ]),
            'address' => $this->faker->ipv4(),
            'source_timestamp' => $votedAt->getTimestampMs(),
            'voted_at' => $votedAt,
            'additional_data' => null,
        ];
    }
}
