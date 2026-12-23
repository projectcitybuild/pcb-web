<?php

namespace Database\Factories;

use App\Domains\Currency\Data\CurrencySource;
use App\Models\Account;
use App\Models\CurrencyTransaction;

/**
 * @extends Factory<CurrencyTransaction>
 */
class CurrencyTransactionFactory extends Factory
{
    /**
     * Define the model's default state. This does not update the account's balance.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'amount' => 100,
            'balance_after' => 100,
            'source' => CurrencySource::STAFF,
            'idempotency_key' => $this->faker->unique()->uuid(),
            'actor_account_id' => Account::factory(),
            'reason' => 'Event prize',
        ];
    }
}
