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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()),
            'uuid' => fake()->unique()->uuid(),
        ];
    }
}
