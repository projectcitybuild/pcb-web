<?php

namespace App\Core\Utilities\Traits;

/**
 * Lists the values of an enum
 */
trait ValueJoinable
{
    public static function values(): array
    {
        return collect(self::cases())
            ->map(fn ($c) => $c->value)
            ->toArray();
    }
}
