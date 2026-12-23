<?php

namespace App\Domains\Bans\Data;

enum PlayerBanEventStatus: string
{
    case APPLIED = 'applied';
    case STALE = 'stale';
}
