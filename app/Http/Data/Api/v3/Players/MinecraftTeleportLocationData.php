<?php

namespace App\Http\Data\Api\v3\Players;

use Spatie\LaravelData\Data;

class MinecraftTeleportLocationData extends Data
{
    public function __construct(
        public string $world_uuid,
        public string $world_name,
        public float $x,
        public float $y,
        public float $z,
        public float $pitch,
        public float $yaw,
    ) {}
}
