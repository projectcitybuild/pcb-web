<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\Entitlements\Data\PermissionNode;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionPermissionNodeData')]
class MinecraftConnectionPermissionNodeData extends Data
{
    /**
     * @param  string  $node  Permission node to give the player directly
     * @param  string|null  $expires_at  ISO 8601 time that the player loses the node, or null if it is permanent
     */
    public function __construct(
        public string $node,
        public ?string $expires_at,
    ) {}

    public static function fromEntitlement(PermissionNode $node): self
    {
        return new self(
            node: $node->node,
            expires_at: $node->expiresAt?->toIso8601String(),
        );
    }
}
