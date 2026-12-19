<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\Services\SocialRelationships;
use App\Models\Account;

final class RemoveFriend
{
    public function __construct(
        private readonly SocialRelationships $relationships,
    ) {}

    public function execute(Account $account, Account $friend): void
    {
        if ($this->relationships->deleteFriendship($account, $friend) === 0) {
            throw SocialActionException::notFriends();
        }
    }
}
