<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\AccountFriendRequest;

/**
 * @extends Factory<AccountFriendRequest>
 */
class AccountFriendRequestFactory extends Factory
{
    protected $model = AccountFriendRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sender_account_id' => Account::factory(),
            'recipient_account_id' => Account::factory(),
            'expires_at' => now()->addDays(AccountFriendRequest::EXPIRY_DAYS),
        ];
    }

    public function expired(): self
    {
        return $this->state(fn () => ['expires_at' => now()->subMinute()]);
    }
}
