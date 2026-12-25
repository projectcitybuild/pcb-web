<?php

namespace App\Http\Data\Api\v3\Server;

use App\Models\Cosmetic;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftCosmeticsData')]
class MinecraftCosmeticsData extends Data
{
    /**
     * @param  list<MinecraftCosmeticData>  $cosmetics  In the order of the menu
     */
    public function __construct(
        public array $cosmetics,
    ) {}

    /** @param Collection<int, Cosmetic> $cosmetics */
    public static function fromModels(Collection $cosmetics): self
    {
        return new self($cosmetics->map(fn (Cosmetic $cosmetic) => MinecraftCosmeticData::fromModel($cosmetic))->values()->all());
    }
}
