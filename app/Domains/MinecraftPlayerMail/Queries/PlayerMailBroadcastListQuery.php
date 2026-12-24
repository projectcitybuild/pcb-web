<?php

namespace App\Domains\MinecraftPlayerMail\Queries;

use App\Core\Utilities\LikePattern;
use App\Models\PlayerMailBroadcast;
use Illuminate\Database\Eloquent\Builder;

final class PlayerMailBroadcastListQuery
{
    /**
     * Unsorted, so the caller can apply its own order and pagination. The mail and its author are
     * joined so that the list can be ordered by subject or sender.
     *
     * @param  array{search?: string|null, status?: string|null}  $filters
     * @return Builder<PlayerMailBroadcast>
     */
    public function filtered(array $filters): Builder
    {
        return PlayerMailBroadcast::query()
            ->leftJoin('minecraft_player_mails', 'minecraft_player_mails.id', '=', 'minecraft_player_mail_broadcasts.mail_id')
            ->leftJoin('accounts', 'accounts.id', '=', 'minecraft_player_mails.created_by_account_id')
            ->select('minecraft_player_mail_broadcasts.*')
            ->with(['mail.createdByAccount'])
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('mail', fn (Builder $mailQuery) => $mailQuery->where('subject', 'like', LikePattern::contains($search)));
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status));
    }
}
