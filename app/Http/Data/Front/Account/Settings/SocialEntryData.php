<?php

namespace App\Http\Data\Front\Account\Settings;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Data;

/**
 * A friend, friend request or block on the social settings page.
 */
final class SocialEntryData extends Data
{
    /**
     * @param  int  $id  ID of the other account
     * @param  string  $name  Alias of the account's most recently connected Minecraft player, as shown in-game
     * @param  string|null  $avatarUuid  Hyphenated UUID of that player. Null if the account has no player
     * @param  CarbonInterface  $since  When the relationship (block, friendship or request) was created
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $avatarUuid,
        public CarbonInterface $since,
    ) {}

    /**
     * Expects the account's `minecraftAccount` relation to be loaded.
     */
    public static function fromAccount(Account $account, CarbonInterface $since): self
    {
        $player = $account->minecraftAccount
            ->sortByDesc(fn (MinecraftPlayer $player) => $player->last_connected_at?->getTimestamp() ?? 0)
            ->first();

        return new self(
            id: $account->id,
            name: $player->alias ?? $account->username,
            avatarUuid: $player === null ? null : (new MinecraftUUID($player->uuid))->full(),
            since: $since,
        );
    }
}
