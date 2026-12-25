<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\Entitlements\Data\OwnedCosmetic;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionCosmeticData')]
class MinecraftConnectionCosmeticData extends Data
{
    /**
     * @param  string  $id  ID in the cosmetic catalogue of the plugin, such as `trail.flame`
     * @param  string|null  $expires_at  ISO 8601 time that the player loses the cosmetic, or null if it is permanent
     */
    public function __construct(
        public string $id,
        public ?string $expires_at,
    ) {}

    public static function fromEntitlement(OwnedCosmetic $cosmetic): self
    {
        return new self(
            id: $cosmetic->id,
            expires_at: $cosmetic->expiresAt?->toIso8601String(),
        );
    }
}
