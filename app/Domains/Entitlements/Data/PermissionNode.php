<?php

namespace App\Domains\Entitlements\Data;

use Carbon\CarbonInterface;

/**
 * A Minecraft permission node to give the player directly.
 */
final readonly class PermissionNode
{
    public function __construct(
        public string $node,
        public ?CarbonInterface $expiresAt,
    ) {}
}
