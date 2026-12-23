<?php

namespace App\Domains\MinecraftPlayers\Data;

enum TeleportMode: string
{
    case OFF = 'off';
    case REQUEST = 'request';
    case AUTO = 'auto';
}
