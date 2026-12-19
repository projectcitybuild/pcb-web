<?php

namespace App\Domains\Social\Services;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Social\Exceptions\SocialActionException;
use App\Models\Account;
use App\Models\MinecraftPlayer;

/**
 * Blocks and friendships are stored between PCB accounts, but the game only knows
 * Minecraft UUIDs. This resolves the account behind each UUID.
 */
final class SocialAccountResolver
{
    public function actor(MinecraftUUID $uuid): Account
    {
        $account = MinecraftPlayer::whereUuid($uuid)->first()?->account;
        if ($account === null) {
            throw SocialActionException::accountRequired();
        }
        return $account;
    }

    /**
     * @return array{0: Account, 1: Account} The actor's account and the target's account
     */
    public function actorAndTarget(MinecraftUUID $actorUuid, MinecraftUUID $targetUuid): array
    {
        $actor = $this->actor($actorUuid);

        $targetPlayer = MinecraftPlayer::whereUuid($targetUuid)->first();
        if ($targetPlayer === null) {
            throw SocialActionException::targetNotFound();
        }
        $target = $targetPlayer->account;
        if ($target === null) {
            throw SocialActionException::targetAccountRequired();
        }
        // Also catches a player targeting one of their own alt accounts
        if ($actor->is($target)) {
            throw SocialActionException::cannotTargetSelf();
        }
        return [$actor, $target];
    }
}
