<?php

namespace App\Core\Domains\MinecraftUUID\Data;

class MinecraftUUIDLookup
{
    public function __construct(
        public readonly string $username,
        public readonly MinecraftUUID $uuid,
    ) {}

    /**
     * Parses a PlayerDB response, returning null when the player was not found or the body is not the expected shape.
     *
     * @param  array<string, mixed>|null  $response  The decoded JSON body, or null if it was not JSON
     */
    public static function fromResponse(?array $response): ?self
    {
        if (($response['success'] ?? false) !== true) {
            return null;
        }

        $player = $response['data']['player'] ?? null;
        if (! is_array($player) || ! isset($player['username'], $player['id'])) {
            return null;
        }

        return new MinecraftUUIDLookup(
            username: $player['username'],
            uuid: new MinecraftUUID($player['id']),
        );
    }
}
