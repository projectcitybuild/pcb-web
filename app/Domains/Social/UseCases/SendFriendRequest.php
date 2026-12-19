<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Data\FriendRequestOutcome;
use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\Services\SocialRelationships;
use App\Models\Account;
use App\Models\AccountFriendRequest;

final class SendFriendRequest
{
    public function __construct(
        private readonly SocialRelationships $relationships,
        private readonly AcceptFriendRequest $acceptFriendRequest,
    ) {}

    public function execute(Account $sender, Account $recipient): FriendRequestOutcome
    {
        if ($this->relationships->hasBlocked($sender, $recipient)) {
            throw SocialActionException::senderHasBlockedTarget();
        }
        if ($this->relationships->hasBlocked($recipient, $sender)) {
            throw SocialActionException::friendRequestUnavailable();
        }
        if ($this->relationships->areFriends($sender, $recipient)) {
            throw SocialActionException::alreadyFriends();
        }

        // If the other player already asked to be friends, treat this as accepting it
        $reverseRequestExists = AccountFriendRequest::pending()
            ->where('sender_account_id', $recipient->id)
            ->where('recipient_account_id', $sender->id)
            ->exists();

        if ($reverseRequestExists) {
            $this->acceptFriendRequest->execute(recipient: $sender, sender: $recipient);

            return FriendRequestOutcome::ACCEPTED;
        }

        $existing = AccountFriendRequest::where('sender_account_id', $sender->id)
            ->where('recipient_account_id', $recipient->id)
            ->first();

        if ($existing !== null && $existing->expires_at->isFuture()) {
            throw SocialActionException::requestAlreadySent();
        }

        // Re-use an expired request row that hasn't been pruned yet
        AccountFriendRequest::updateOrCreate(
            [
                'sender_account_id' => $sender->id,
                'recipient_account_id' => $recipient->id,
            ],
            [
                'expires_at' => now()->addDays(AccountFriendRequest::EXPIRY_DAYS),
            ],
        );

        return FriendRequestOutcome::SENT;
    }
}
