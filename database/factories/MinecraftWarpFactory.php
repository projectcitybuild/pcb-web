<?php

namespace Database\Factories;

use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;

class MinecraftWarpFactory extends Factory
{
    protected $model = MinecraftWarp::class;

    public function definition()
    {
        return [
            'name' => strtolower($this->faker->unique()->firstName),
            'world_id' => MinecraftWorld::factory(),
            'x' => $this->faker->numberBetween(0, 20000),
            'y' => $this->faker->numberBetween(0, 20000),
            'z' => $this->faker->numberBetween(0, 20000),
            'pitch' => $this->faker->randomFloat(nbMaxDecimals: 1, min: 0, max: 100),
            'yaw' => $this->faker->randomFloat(nbMaxDecimals: 1, min: 0, max: 100),
            'created_at' => $this->faker->dateTime,
            'updated_at' => $this->faker->dateTime,
        ];
    }
}
