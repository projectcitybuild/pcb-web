<?php

namespace App\Domains\MinecraftPlayerMail\UseCases;

use App\Models\Account;
use App\Models\PlayerMailRecipient;
use Illuminate\Contracts\Pagination\Paginator;

/**
 * Gets the mail received by every Minecraft player linked to an account, newest first.
 */
class GetAccountMailInbox
{
    /**
     * @return Paginator<int, PlayerMailRecipient>
     */
    public function execute(Account $account, int $perPage): Paginator
    {
        return PlayerMailRecipient::query()
            ->whereIn('player_id', $account->minecraftAccount()->select('id'))
            ->with([
                'mail:id,sender_player_id,sender_name,category,subject',
                'player:id,alias',
            ])
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->simplePaginate($perPage);
    }
}
