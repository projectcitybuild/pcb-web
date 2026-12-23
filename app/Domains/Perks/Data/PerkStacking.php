<?php

namespace App\Domains\Perks\Data;

/**
 * What happens when an account is granted a perk it already has.
 */
enum PerkStacking: string
{
    // The new grant starts when the current one ends.
    case EXTEND = 'extend';

    // The new grant starts immediately and its amounts are added to the current ones.
    case STACK = 'stack';
}
