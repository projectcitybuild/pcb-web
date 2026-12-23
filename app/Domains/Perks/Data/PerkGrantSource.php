<?php

namespace App\Domains\Perks\Data;

enum PerkGrantSource: string
{
    case PAYMENT = 'payment';
    case STAFF = 'staff';
}
