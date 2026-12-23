<?php

namespace App\Domains\Entitlements\Data;

use Carbon\CarbonInterface;

/**
 * A LuckPerms group to put the player in.
 */
final readonly class PermissionGroup
{
    public function __construct(
        public string $name,
        public ?CarbonInterface $expiresAt,
    ) {}
}
