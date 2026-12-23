<?php

namespace App\Domains\MinecraftPlayers\Data;

enum MoveMode: string
{
    case WALK = 'walk';
    case FLY = 'fly';
}
