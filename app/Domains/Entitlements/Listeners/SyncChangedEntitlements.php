<?php

namespace App\Domains\Entitlements\Listeners;

use App\Core\Domains\Discord\DiscordRoleSyncDispatcher;
use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Models\MinecraftPlayer;

/**
 * Tells Discord and the Minecraft servers to fetch the account's entitlements again.
 */
final class SyncChangedEntitlements
{
    public function __construct(
        private readonly DiscordRoleSyncDispatcher $discordRoleSyncDispatcher,
    ) {}

    public function handle(EntitlementsChanged $event): void
    {
        $this->discordRoleSyncDispatcher->dispatchForAccountId($event->accountId);

        MinecraftPlayer::where('account_id', $event->accountId)
            ->get()
            ->each(fn (MinecraftPlayer $player) => MinecraftPlayerUpdated::dispatch($player));
    }
}
