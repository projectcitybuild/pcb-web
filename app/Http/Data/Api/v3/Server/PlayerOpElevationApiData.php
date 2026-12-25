<?php

namespace App\Http\Data\Api\v3\Server;

use App\Models\PlayerOpElevation;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

/**
 * An operator elevation as sent to the Minecraft servers. PCBridge generates its models from this schema, so its name and fields are a
 * contract: do not rename or remove them.
 */
#[SchemaName('PlayerOpElevation')]
class PlayerOpElevationApiData extends Data
{
    public function __construct(
        public int $id,
        public int $player_id,
        public string $reason,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $started_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public CarbonInterface $ended_at,
    ) {}

    public static function fromModel(PlayerOpElevation $elevation): self
    {
        return new self(
            id: $elevation->id,
            player_id: $elevation->player_id,
            reason: $elevation->reason,
            started_at: $elevation->started_at,
            ended_at: $elevation->ended_at,
        );
    }
}
