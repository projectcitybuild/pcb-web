<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\MinecraftPlayerLoadout;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionLoadoutData')]
class MinecraftConnectionLoadoutData extends Data
{
    /** @var list<string> */
    public array $cosmetic_ids;

    /**
     * @param  list<string>  $cosmetic_ids  What the player chose to wear, including cosmetics they no longer own
     * @param  string  $changed_at  ISO 8601 time of the change, with milliseconds
     */
    public function __construct(
        array $cosmetic_ids,
        public string $changed_at,
    ) {
        $this->cosmetic_ids = $cosmetic_ids;
    }

    public static function fromModel(MinecraftPlayerLoadout $loadout): self
    {
        return new self(
            cosmetic_ids: $loadout->cosmetic_ids,
            changed_at: $loadout->changed_at->toIso8601ZuluString('millisecond'),
        );
    }
}
