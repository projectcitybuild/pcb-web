<?php

namespace App\Http\Data\Api\v3\Server;

use App\Models\Cosmetic;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftCosmeticData')]
class MinecraftCosmeticData extends Data
{
    /**
     * @param  string  $id  The slot and the key in the slot, such as `trail.flame`
     * @param  int  $schema_version  Ignore the cosmetic if the plugin does not know this version of the settings
     * @param  object  $settings  The slot decides which settings there are
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $schema_version,
        public object $settings,
    ) {}

    public static function fromModel(Cosmetic $cosmetic): self
    {
        $revision = $cosmetic->publishedRevision;

        return new self(
            id: $cosmetic->key,
            name: $revision->name,
            schema_version: $revision->schema_version,
            settings: (object) $revision->settings,
        );
    }
}
