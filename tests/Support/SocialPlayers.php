<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\MinecraftPlayer;

final class SocialPlayers
{
    /**
     * A Minecraft player with a linked PCB account.
     */
    public static function linked(?Account $account = null): MinecraftPlayer
    {
        $account ??= Account::factory()->create();

        return MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    }

    /**
     * A Minecraft player without a PCB account.
     */
    public static function unlinked(): MinecraftPlayer
    {
        return MinecraftPlayer::factory()->create(['account_id' => null]);
    }
}
