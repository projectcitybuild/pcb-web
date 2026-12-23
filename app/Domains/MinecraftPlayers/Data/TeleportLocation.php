<?php

namespace App\Domains\MinecraftPlayers\Data;

final readonly class TeleportLocation
{
    public function __construct(
        public string $worldUuid,
        public string $worldName,
        public float $x,
        public float $y,
        public float $z,
        public float $pitch,
        public float $yaw,
    ) {}

    /**
     * @param  array{
     *     world_uuid: string,
     *     world_name: string,
     *     x: int|float|string,
     *     y: int|float|string,
     *     z: int|float|string,
     *     pitch: int|float|string,
     *     yaw: int|float|string
     * }  $validated
     */
    public static function fromValidatedRequest(array $validated): self
    {
        return new self(
            worldUuid: $validated['world_uuid'],
            worldName: $validated['world_name'],
            x: (float) $validated['x'],
            y: (float) $validated['y'],
            z: (float) $validated['z'],
            pitch: (float) $validated['pitch'],
            yaw: (float) $validated['yaw'],
        );
    }
}
