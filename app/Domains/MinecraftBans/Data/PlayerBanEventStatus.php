<?php

namespace App\Domains\MinecraftBans\Data;

enum PlayerBanEventStatus: string
{
    case APPLIED = 'applied';
    case STALE = 'stale';
}
