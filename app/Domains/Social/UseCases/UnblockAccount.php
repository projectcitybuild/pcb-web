<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\Services\SocialRelationships;
use App\Models\Account;
use App\Models\AccountBlock;

final class UnblockAccount
{
    public function __construct(
        private readonly SocialRelationships $relationships,
    ) {}

    public function execute(Account $blocker, Account $blocked): void
    {
        $deleted = AccountBlock::where('blocker_account_id', $blocker->id)
            ->where('blocked_account_id', $blocked->id)
            ->delete();

        if ($deleted === 0) {
            throw SocialActionException::notBlocked();
        }

        $this->relationships->notifyServers($blocker, $blocked);
    }
}
