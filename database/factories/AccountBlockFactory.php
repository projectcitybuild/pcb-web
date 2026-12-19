<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\AccountBlock;

/**
 * @extends Factory<AccountBlock>
 */
class AccountBlockFactory extends Factory
{
    protected $model = AccountBlock::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blocker_account_id' => Account::factory(),
            'blocked_account_id' => Account::factory(),
        ];
    }
}
