<?php

namespace App\Http\Data\Admin\Manage\Players;

use App\Models\MinecraftPlayer;
use Spatie\LaravelData\Data;

/**
 * The least that is needed to show a player beside another record.
 */
class AdminPlayerSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $uuid,
        public ?string $alias,
    ) {}

    public static function fromModel(MinecraftPlayer $player): self
    {
        return new self(
            id: $player->id,
            uuid: $player->uuid,
            alias: $player->alias,
        );
    }
}
