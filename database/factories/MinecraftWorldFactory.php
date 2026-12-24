<?php

namespace Database\Factories;

use App\Models\MinecraftWorld;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MinecraftWorld>
 */
class MinecraftWorldFactory extends Factory
{
    /**
     * A world that staff haven't named yet.
     */
    public function unnamed(): static
    {
        // A closure per attribute runs after every state, so an overridden UUID is used.
        return $this->state([
            'name' => fn (array $attributes): string => MinecraftWorld::placeholderName($attributes['uuid']),
        ]);
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->words(3, true)),
            'uuid' => fake()->unique()->uuid(),
        ];
    }
}
