<?php

namespace App\Http\Data;

use App\Models\GameIPBan;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

#[SchemaName('MinecraftConnectionBansData')]
class MinecraftConnectionBansData extends Data
{
    public function __construct(
        public ?MinecraftPlayerBanData $uuid,
        #[LiteralTypeScriptType('Record<string, JsonValue> | null')]
        public ?GameIPBan $ip,
    ) {}
}
