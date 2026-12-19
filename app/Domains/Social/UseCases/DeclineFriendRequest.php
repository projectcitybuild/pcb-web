<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Models\Account;
use App\Models\AccountFriendRequest;

final class DeclineFriendRequest
{
    public function execute(Account $recipient, Account $sender): void
    {
        $deleted = AccountFriendRequest::pending()
            ->where('sender_account_id', $sender->id)
            ->where('recipient_account_id', $recipient->id)
            ->delete();

        if ($deleted === 0) {
            throw SocialActionException::noPendingRequest();
        }
    }
}
