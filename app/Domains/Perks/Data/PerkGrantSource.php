<?php

namespace App\Domains\Perks\Data;

enum PerkGrantSource: string
{
    case PURCHASE = 'purchase';
    case STAFF = 'staff';
}
