<?php

namespace Database\Factories;

use App\Models\ShopItem;

/**
 * @extends Factory<ShopItem>
 */
class ShopItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(3, asText: true),
            'price' => 300,
            'is_listed' => true,
        ];
    }
}
