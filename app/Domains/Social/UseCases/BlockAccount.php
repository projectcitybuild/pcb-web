<?php

namespace App\Domains\Social\UseCases;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\Services\SocialRelationships;
use App\Models\Account;
use App\Models\AccountBlock;
use Illuminate\Support\Facades\DB;

final class BlockAccount
{
    public function __construct(
        private readonly SocialRelationships $relationships,
    ) {}

    public function execute(Account $blocker, Account $blocked): AccountBlock
    {
        if ($blocked->isStaff()) {
            throw SocialActionException::cannotBlockStaff();
        }
        if ($this->relationships->hasBlocked($blocker, $blocked)) {
            throw SocialActionException::alreadyBlocked();
        }

        $block = DB::transaction(function () use ($blocker, $blocked): AccountBlock {
            // Blocking ends any friendship and pending friend requests, in both directions
            $this->relationships->deleteFriendship($blocker, $blocked);
            $this->relationships->deleteFriendRequests($blocker, $blocked);

            return AccountBlock::create([
                'blocker_account_id' => $blocker->id,
                'blocked_account_id' => $blocked->id,
            ]);
        });

        $this->relationships->notifyServers($blocker, $blocked);

        return $block;
    }
}
