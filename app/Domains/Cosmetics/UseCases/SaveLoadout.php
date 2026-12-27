<?php

namespace App\Domains\Cosmetics\UseCases;

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerLoadout;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SaveLoadout
{
    /**
     * How far the clock of a server can be ahead before its times are changed. Up to this limit, a change that is sent
     * again keeps its time, so that it cannot replace a later change. It must be short, because a change from another
     * server is ignored for as long as the saved time is in the future.
     */
    private const int CLOCK_TOLERANCE_SECONDS = 5;

    /**
     * Replaces what the player wears, unless a later change was already saved. Servers retry, so changes can arrive
     * twice or out of order.
     *
     * Ownership isn't checked, because a perk can end or be renewed at any time. PCBridge only shows what is owned.
     *
     * @param  list<string>  $cosmeticIds
     */
    public function execute(MinecraftPlayer $player, array $cosmeticIds, CarbonImmutable $changedAt): void
    {
        // A server whose clock is far ahead must not block the changes from other servers
        $changedAt = $changedAt->min(CarbonImmutable::now()->addSeconds(self::CLOCK_TOLERANCE_SECONDS));

        DB::transaction(function () use ($player, $cosmeticIds, $changedAt): void {
            // Serialises changes to the player's loadout, which may not have a row to lock yet.
            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ).
            MinecraftPlayer::whereKey($player->id)->lockForUpdate()->firstOrFail();

            $loadout = MinecraftPlayerLoadout::find($player->id);
            if ($loadout !== null && $loadout->changed_at->gte($changedAt)) {
                return;
            }

            MinecraftPlayerLoadout::updateOrCreate(
                ['player_id' => $player->id],
                ['cosmetic_ids' => $cosmeticIds, 'changed_at' => $changedAt],
            );
        });
    }
}
