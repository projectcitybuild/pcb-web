<?php

namespace App\Domains\MinecraftPlayerMail\UseCases;

use App\Models\Account;
use App\Models\PlayerMailRecipient;

/**
 * Counts the unread mail of every Minecraft player linked to an account.
 */
class CountUnreadAccountMail
{
    public function execute(Account $account): int
    {
        return PlayerMailRecipient::query()
            ->whereIn('player_id', $account->minecraftAccount()->select('id'))
            ->whereNull('read_at')
            ->count();
    }
}
