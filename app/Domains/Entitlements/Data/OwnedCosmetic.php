<?php

namespace App\Domains\Entitlements\Data;

use Carbon\CarbonInterface;

/**
 * A cosmetic the account may wear in-game.
 */
final readonly class OwnedCosmetic
{
    public function __construct(
        public string $id,
        public ?CarbonInterface $expiresAt,
    ) {}
}
