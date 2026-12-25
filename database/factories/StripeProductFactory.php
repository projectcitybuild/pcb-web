<?php

namespace Database\Factories;

use App\Core\Domains\Payment\Data\ProductKind;
use App\Models\StripeProduct;
use Illuminate\Support\Str;

class StripeProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = StripeProduct::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'price_id' => Str::random(),
            'product_id' => Str::random(),
        ];
    }

    public function currencyPack(): static
    {
        return $this->state(fn (): array => [
            'kind' => ProductKind::CURRENCY,
            'name' => fake()->unique()->words(3, asText: true),
            'unit_amount' => 500,
            'currency' => 'usd',
            'currency_amount' => 500,
            'is_listed' => true,
        ]);
    }
}
