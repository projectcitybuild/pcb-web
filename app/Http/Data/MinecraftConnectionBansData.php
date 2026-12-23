<?php

namespace App\Http\Data;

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
