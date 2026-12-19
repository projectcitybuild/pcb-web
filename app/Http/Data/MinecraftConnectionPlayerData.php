<?php

namespace App\Http\Data;

use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

#[SchemaName('MinecraftConnectionPlayerData')]
class MinecraftConnectionPlayerData extends Data
{
    /** @var list<MinecraftConnectionRoleData> */
    public array $roles;

    /** @var list<MinecraftConnectionBadgeData> */
    public array $badges;

    public function __construct(
        #[LiteralTypeScriptType('Record<string, JsonValue> | null')]
        public ?Account $account,
        #[LiteralTypeScriptType('Record<string, JsonValue>')]
        public MinecraftPlayer $player,
        array $roles,
        array $badges,
        #[LiteralTypeScriptType('Record<string, JsonValue> | null')]
        public ?PlayerOpElevation $elevation,
        public MinecraftConnectionSocialData $social,
    ) {
        $this->roles = $roles;
        $this->badges = $badges;
    }
}
