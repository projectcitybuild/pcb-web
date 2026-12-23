<?php

namespace Database\Factories;

use App\Domains\Perks\Data\PerkGrantSource;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;

/**
 * @extends Factory<PerkGrant>
 */
class PerkGrantFactory extends Factory
{
    /**
     * Define the model's default state: a permanent grant that has started.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'perk_id' => Perk::factory(),
            'source' => PerkGrantSource::STAFF,
            'quantity' => 1,
            'starts_at' => now(),
            'expires_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => [
            'revoked_at' => now(),
            'revoke_reason' => 'Refunded',
        ]);
    }
}
