<?php

namespace App\Domains\MinecraftPlayerMail\UseCases;

use App\Models\Account;
use App\Models\PlayerMail;
use Illuminate\Contracts\Pagination\Paginator;

/**
 * Gets the mail sent by every Minecraft player linked to an account, newest first.
 */
class GetAccountSentMail
{
    /**
     * @return Paginator<int, PlayerMail>
     */
    public function execute(Account $account, int $perPage): Paginator
    {
        return PlayerMail::query()
            ->whereIn('sender_player_id', $account->minecraftAccount()->select('id'))
            ->with([
                // A recipient can delete their copy of the mail, but the sender still sent it to them
                'recipients' => fn ($query) => $query->withTrashed()->with('player:id,alias'),
                'sender:id,alias',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->simplePaginate($perPage);
    }
}
