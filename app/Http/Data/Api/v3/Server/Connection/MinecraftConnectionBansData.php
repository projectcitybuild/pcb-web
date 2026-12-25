<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Domains\MinecraftEventBus\Data\GameIPBanApiData;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionBansData')]
class MinecraftConnectionBansData extends Data
{
    public function __construct(
        public ?MinecraftPlayerBanData $uuid,
        public ?GameIPBanApiData $ip,
    ) {}
}
