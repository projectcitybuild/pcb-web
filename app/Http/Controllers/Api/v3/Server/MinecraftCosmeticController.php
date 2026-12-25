<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Server\MinecraftCosmeticsData;
use App\Models\Cosmetic;

final class MinecraftCosmeticController extends ApiController
{
    /**
     * Lists every cosmetic that a player can own, which includes retired ones.
     */
    public function __invoke(): MinecraftCosmeticsData
    {
        $cosmetics = Cosmetic::with('publishedRevision')
            ->whereHas('publishedRevision')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return MinecraftCosmeticsData::fromModels($cosmetics);
    }
}
