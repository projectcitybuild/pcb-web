<?php

namespace App\Http\Data\Api\v3\Players;

use App\Models\MinecraftPlayerTeleport;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class MinecraftPlayerTeleportData extends Data
{
    public function __construct(
        public string $id,
        public MinecraftTeleportLocationData $from,
        public MinecraftTeleportLocationData $to,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $teleported_at,
    ) {}

    public static function fromModel(MinecraftPlayerTeleport $teleport): self
    {
        return new self(
            id: $teleport->id,
            from: new MinecraftTeleportLocationData(
                world_uuid: $teleport->fromWorld->uuid,
                world_name: $teleport->from_world_name,
                x: $teleport->from_x,
                y: $teleport->from_y,
                z: $teleport->from_z,
                pitch: $teleport->from_pitch,
                yaw: $teleport->from_yaw,
            ),
            to: new MinecraftTeleportLocationData(
                world_uuid: $teleport->toWorld->uuid,
                world_name: $teleport->to_world_name,
                x: $teleport->to_x,
                y: $teleport->to_y,
                z: $teleport->to_z,
                pitch: $teleport->to_pitch,
                yaw: $teleport->to_yaw,
            ),
            teleported_at: $teleport->teleported_at,
        );
    }
}
