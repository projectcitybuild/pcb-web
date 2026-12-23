<?php

namespace App\Domains\Perks;

final class PerkPermissionAllowlist
{
    public static function allows(string $node): bool
    {
        return in_array($node, config('perks.allowed_permission_nodes'), strict: true);
    }
}
