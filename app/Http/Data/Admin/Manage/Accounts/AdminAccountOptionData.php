<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use App\Models\Account;
use Spatie\LaravelData\Data;

/**
 * The least that is needed to pick an account from a list.
 */
class AdminAccountOptionData extends Data
{
    public function __construct(
        public int $id,
        public string $username,
    ) {}

    public static function fromModel(Account $account): self
    {
        return new self(
            id: $account->id,
            username: $account->username,
        );
    }
}
