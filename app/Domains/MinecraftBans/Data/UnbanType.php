<?php

namespace App\Domains\MinecraftBans\Data;

use App\Core\Utilities\Traits\ValueJoinable;

enum UnbanType: string
{
    use ValueJoinable;

    case EXPIRED = 'expired';
    case MANUAL = 'manual';
    case APPEALED = 'appealed';
}
