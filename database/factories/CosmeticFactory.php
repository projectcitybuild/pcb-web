<?php

namespace Database\Factories;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Models\Cosmetic;

/**
 * @extends Factory<Cosmetic>
 */
class CosmeticFactory extends Factory
{
    protected $model = Cosmetic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'hat.'.$this->faker->unique()->lexify('test_????????'),
            'sort_order' => 1000,
        ];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public function published(string $name = 'Test hat', array $settings = ['item' => 'cake']): self
    {
        return $this->afterCreating(fn (Cosmetic $cosmetic) => $cosmetic->revisions()->create([
            'number' => 1,
            'name' => $name,
            'schema_version' => CosmeticSlot::SCHEMA_VERSION,
            'settings' => $settings,
            'published_at' => now(),
        ]));
    }
}
