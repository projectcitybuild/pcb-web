<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\ShopItem;
use App\Models\ShopPurchase;

/**
 * @extends Factory<ShopPurchase>
 */
class ShopPurchaseFactory extends Factory
{
    /**
     * Define the model's default state. This does not change the account's balance or grant any perks.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'shop_item_id' => ShopItem::factory(),
            'price' => 300,
            'idempotency_key' => $this->faker->unique()->uuid(),
        ];
    }
}
