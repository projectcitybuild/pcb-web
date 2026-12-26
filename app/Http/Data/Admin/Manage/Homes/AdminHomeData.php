<?php

namespace App\Http\Data\Admin\Manage\Homes;

use App\Http\Data\Admin\Manage\Players\AdminPlayerSummaryData;
use App\Models\MinecraftHome;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminHomeData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $world_uuid,
        public string $world_name,
        public float $x,
        public float $y,
        public float $z,
        public string $pitch,
        public string $yaw,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
        public Optional|AdminPlayerSummaryData|null $player,
    ) {}

    public static function fromModel(MinecraftHome $home): self
    {
        return new self(
            id: $home->id,
            name: $home->name,
            world_uuid: $home->world->uuid,
            world_name: $home->world->name,
            x: $home->x,
            y: $home->y,
            z: $home->z,
            pitch: $home->pitch,
            yaw: $home->yaw,
            created_at: $home->created_at,
            updated_at: $home->updated_at,
            player: match (true) {
                ! $home->relationLoaded('player') => Optional::create(),
                $home->player === null => null,
                default => AdminPlayerSummaryData::fromModel($home->player),
            },
        );
    }
}
