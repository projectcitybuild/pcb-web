<?php

namespace Database\Factories;

use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Models\AccountDeletion;

/**
 * @extends Factory<AccountDeletion>
 */
class AccountDeletionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'risk_level' => DeletionRiskLevel::LOW,
            'risk_score' => 0,
            'risk_reasons' => [],
            'scrub_due_at' => now()->addDays(14),
        ];
    }
}
