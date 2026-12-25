<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\Trophy;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionTrophyData')]
class MinecraftConnectionTrophyData extends Data
{
    /**
     * @param  int|null  $placement  1 for first place. Null if the trophy is not for a placement
     */
    public function __construct(
        public string $event_title,
        public ?int $placement,
    ) {}

    public static function fromModel(Trophy $trophy): self
    {
        return new self(
            event_title: $trophy->eventTitle(),
            placement: $trophy->placement,
        );
    }
}
