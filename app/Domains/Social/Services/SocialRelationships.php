<?php

namespace App\Domains\Social\Services;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Models\Account;
use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared queries and side effects for blocks and friendships.
 */
final class SocialRelationships
{
    public function hasBlocked(Account $blocker, Account $blocked): bool
    {
        return AccountBlock::where('blocker_account_id', $blocker->id)
            ->where('blocked_account_id', $blocked->id)
            ->exists();
    }

    public function areFriends(Account $a, Account $b): bool
    {
        return AccountFriendship::where('account_id', $a->id)
            ->where('friend_account_id', $b->id)
            ->exists();
    }

    public function deleteFriendship(Account $a, Account $b): int
    {
        return AccountFriendship::where(fn (Builder $q) => $this->eitherDirection($q, 'account_id', 'friend_account_id', $a, $b))
            ->delete();
    }

    public function deleteFriendRequests(Account $a, Account $b): int
    {
        return AccountFriendRequest::where(fn (Builder $q) => $this->eitherDirection($q, 'sender_account_id', 'recipient_account_id', $a, $b))
            ->delete();
    }

    /**
     * Minecraft UUIDs (hyphenated) of every player on an account that is in a block
     * relationship with the given account, in either direction. The game hides chat,
     * join/leave messages etc. between the given account's players and these.
     *
     * @return Collection<int, string>
     */
    public function blockedPlayerUuids(Account $account): Collection
    {
        $blockedIds = AccountBlock::where('blocker_account_id', $account->id)->pluck('blocked_account_id');
        $blockerIds = AccountBlock::where('blocked_account_id', $account->id)->pluck('blocker_account_id');
        $accountIds = $blockedIds->merge($blockerIds)->unique();

        if ($accountIds->isEmpty()) {
            return collect();
        }
        return MinecraftPlayer::whereIn('account_id', $accountIds)
            ->pluck('uuid')
            ->map(fn (string $uuid) => (new MinecraftUUID($uuid))->full())
            ->values();
    }

    /**
     * Tells every Minecraft server to re-sync the players of the given accounts, so
     * that block changes take effect on servers other than the one the command ran on.
     */
    public function notifyServers(Account ...$accounts): void
    {
        $accountIds = collect($accounts)->pluck('id');

        MinecraftPlayer::whereIn('account_id', $accountIds)
            ->get()
            ->each(fn (MinecraftPlayer $player) => MinecraftPlayerUpdated::dispatch($player));
    }

    private function eitherDirection(Builder $query, string $fromColumn, string $toColumn, Account $a, Account $b): void
    {
        $query
            ->where(fn (Builder $q) => $q->where($fromColumn, $a->id)->where($toColumn, $b->id))
            ->orWhere(fn (Builder $q) => $q->where($fromColumn, $b->id)->where($toColumn, $a->id));
    }
}
