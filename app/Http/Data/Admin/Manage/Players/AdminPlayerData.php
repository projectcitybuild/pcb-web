<?php

namespace App\Http\Data\Admin\Manage\Players;

use App\Http\Data\Admin\Manage\Accounts\AdminAccountOptionData;
use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminPlayerData extends Data
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $alias,
        public ?string $nickname,
        public bool $muted,
        public bool $connection_flagged,
        public float $walk_speed,
        public float $fly_speed,
        public ?string $last_location_world_uuid,
        public ?float $last_location_x,
        public ?float $last_location_y,
        public ?float $last_location_z,
        public ?float $last_location_pitch,
        public ?float $last_location_yaw,
        public Optional|int $votes_count,
        public int $play_time,
        public int $afk_time,
        public int $blocks_placed,
        public int $blocks_destroyed,
        public int $blocks_travelled,
        public ?int $account_id,
        public Optional|AdminAccountOptionData|null $account,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $last_seen_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $last_connected_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
    ) {}

    public static function fromModel(MinecraftPlayer $player): self
    {
        $votesCount = $player->getAttribute('votes_count');

        return new self(
            id: $player->id,
            uuid: $player->uuid,
            alias: $player->alias,
            nickname: $player->nickname,
            muted: (bool) $player->muted,
            connection_flagged: (bool) $player->connection_flagged,
            walk_speed: (float) $player->walk_speed,
            fly_speed: (float) $player->fly_speed,
            last_location_world_uuid: $player->lastLocationWorld?->uuid,
            last_location_x: $player->last_location_x,
            last_location_y: $player->last_location_y,
            last_location_z: $player->last_location_z,
            last_location_pitch: $player->last_location_pitch,
            last_location_yaw: $player->last_location_yaw,
            votes_count: $votesCount === null ? Optional::create() : (int) $votesCount,
            play_time: $player->play_time,
            afk_time: $player->afk_time,
            blocks_placed: $player->blocks_placed,
            blocks_destroyed: $player->blocks_destroyed,
            blocks_travelled: $player->blocks_travelled,
            account_id: $player->account_id,
            account: match (true) {
                ! $player->relationLoaded('account') => Optional::create(),
                $player->account === null => null,
                default => AdminAccountOptionData::fromModel($player->account),
            },
            last_seen_at: $player->last_seen_at,
            last_connected_at: $player->last_connected_at,
            created_at: $player->created_at,
            updated_at: $player->updated_at,
        );
    }
}
