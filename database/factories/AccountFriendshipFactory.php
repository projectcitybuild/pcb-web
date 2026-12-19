<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\AccountFriendship;

/**
 * Creates one direction of a friendship. Use AccountFriendship::factory()->between($a, $b)
 * in tests to create both mirrored rows.
 *
 * @extends Factory<AccountFriendship>
 */
class AccountFriendshipFactory extends Factory
{
    protected $model = AccountFriendship::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'friend_account_id' => Account::factory(),
        ];
    }

    public function between(Account $account, Account $friend): void
    {
        $this->create(['account_id' => $account->id, 'friend_account_id' => $friend->id]);
        $this->create(['account_id' => $friend->id, 'friend_account_id' => $account->id]);
    }
}
