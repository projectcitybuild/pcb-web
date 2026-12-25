<?php

namespace App\Http\Data\Api\v3\Players\Social;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * Another account in a block/friend relationship, described for display in-game.
 */
class SocialAccountData extends Data
{
    /**
     * @param  string  $name  Alias of the account's most recently connected Minecraft player
     * @param  list<string>  $uuids  Hyphenated UUIDs of every Minecraft player on the account
     * @param  CarbonInterface  $since  When the relationship (block, friendship or request) was created
     */
    public function __construct(
        public string $name,
        public array $uuids,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $since,
    ) {}

    /**
     * Expects the account's `minecraftAccount` relation to be loaded.
     */
    public static function fromAccount(Account $account, CarbonInterface $since): self
    {
        $players = $account->minecraftAccount
            ->sortByDesc(fn (MinecraftPlayer $player) => $player->last_connected_at?->getTimestamp() ?? 0)
            ->values();

        return new self(
            name: $players->first()->alias ?? $account->username,
            uuids: $players
                ->map(fn (MinecraftPlayer $player) => (new MinecraftUUID($player->uuid))->full())
                ->all(),
            since: $since,
        );
    }
}
