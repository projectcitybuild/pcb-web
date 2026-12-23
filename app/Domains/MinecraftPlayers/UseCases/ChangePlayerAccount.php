<?php

namespace App\Domains\MinecraftPlayers\UseCases;

use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\DB;

/**
 * Links a player to an account, or unlinks it.
 *
 * A player's roles and perks come from its account, so the Minecraft servers are told to fetch them again.
 */
final class ChangePlayerAccount
{
    /**
     * Saves the player, including any other unsaved changes.
     *
     * @param  int|null  $accountId  The account to link to, or null to unlink the player
     */
    public function execute(MinecraftPlayer $player, ?int $accountId): void
    {
        $hasChanged = $player->getOriginal('account_id') !== $accountId;

        $player->account_id = $accountId;
        $player->save();
        $player->unsetRelation('account');

        if ($hasChanged) {
            DB::afterCommit(fn () => MinecraftPlayerUpdated::dispatch($player));
        }
    }
}
