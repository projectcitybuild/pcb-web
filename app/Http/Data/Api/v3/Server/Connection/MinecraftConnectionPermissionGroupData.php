<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\Entitlements\Data\PermissionGroup;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionPermissionGroupData')]
class MinecraftConnectionPermissionGroupData extends Data
{
    /**
     * @param  string  $name  Name of the LuckPerms group
     * @param  string|null  $expires_at  ISO 8601 time that the player leaves the group, or null if it does not end by itself
     */
    public function __construct(
        public string $name,
        public ?string $expires_at,
    ) {}

    public static function fromEntitlement(PermissionGroup $group): self
    {
        return new self(
            name: $group->name,
            expires_at: $group->expiresAt?->toIso8601String(),
        );
    }
}
