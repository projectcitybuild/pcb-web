<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\Services\SocialRelationships;
use App\Models\Account;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use Illuminate\Support\Facades\DB;

final class AcceptFriendRequest
{
    public function __construct(
        private readonly SocialRelationships $relationships,
    ) {}

    public function execute(Account $recipient, Account $sender): void
    {
        $requestExists = AccountFriendRequest::pending()
            ->where('sender_account_id', $sender->id)
            ->where('recipient_account_id', $recipient->id)
            ->exists();

        if (! $requestExists) {
            throw SocialActionException::noPendingRequest();
        }

        DB::transaction(function () use ($recipient, $sender) {
            $this->relationships->deleteFriendRequests($recipient, $sender);

            $now = now();
            AccountFriendship::insertOrIgnore([
                ['account_id' => $recipient->id, 'friend_account_id' => $sender->id, 'created_at' => $now, 'updated_at' => $now],
                ['account_id' => $sender->id, 'friend_account_id' => $recipient->id, 'created_at' => $now, 'updated_at' => $now],
            ]);
        });
    }
}
