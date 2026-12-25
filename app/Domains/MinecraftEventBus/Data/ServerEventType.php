<?php

namespace App\Domains\MinecraftEventBus\Data;

/**
 * Something that a Minecraft server must act on. PCBridge generates its types from this enum, so the values are a contract:
 * do not rename them.
 */
enum ServerEventType: string
{
    // The key is the player's UUID. This includes bans, because the server also checks those when it fetches the player.
    case PLAYER_CHANGED = 'player_changed';

    case CONFIG_CHANGED = 'config_changed';

    case COSMETICS_CHANGED = 'cosmetics_changed';

    case MAIL_RECEIVED = 'mail_received';
}
