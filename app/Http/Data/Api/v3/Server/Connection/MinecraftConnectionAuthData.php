<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionAuthData')]
class MinecraftConnectionAuthData extends Data
{
    public function __construct(
        public ?MinecraftConnectionBansData $bans,
        public ?MinecraftConnectionPlayerData $player,
    ) {}
}
