<?php

namespace App\Domains\Cosmetics;

/**
 * Names a cosmetic by its slot and its key in that slot, such as `trail.flame`.
 *
 * Perks and loadouts refer to it in PCBridge too, so it must never change once players own the cosmetic.
 */
final class CosmeticId
{
    public const string PATTERN = '/\A[a-z][a-z0-9_]{0,29}\.[a-z0-9][a-z0-9_]{0,59}\z/';
}
