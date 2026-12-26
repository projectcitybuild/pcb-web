<?php

namespace App\Http\Data\Admin\Manage\Players;

use App\Http\Data\Admin\Manage\Accounts\AdminAccountOptionData;
use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminPlayerListData extends Data
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $alias,
        public ?AdminAccountOptionData $account,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $last_seen_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $updated_at,
    ) {}

    public static function fromModel(MinecraftPlayer $player): self
    {
        return new self(
            id: $player->id,
            uuid: $player->uuid,
            alias: $player->alias,
            account: $player->account === null ? null : AdminAccountOptionData::fromModel($player->account),
            last_seen_at: $player->last_seen_at,
            created_at: $player->created_at,
            updated_at: $player->updated_at,
        );
    }
}
