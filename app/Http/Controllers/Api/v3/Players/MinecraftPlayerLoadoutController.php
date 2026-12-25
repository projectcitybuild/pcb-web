<?php

namespace App\Http\Controllers\Api\v3\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Cosmetics\CosmeticId;
use App\Domains\Cosmetics\UseCases\SaveLoadout;
use App\Http\Controllers\ApiController;
use App\Models\MinecraftPlayer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MinecraftPlayerLoadoutController extends ApiController
{
    public function update(Request $request, MinecraftUUID $uuid, SaveLoadout $saveLoadout): Response
    {
        $validated = $request->validate([
            'cosmetic_ids' => ['present', 'array', 'list', 'max:50'],
            'cosmetic_ids.*' => ['string', 'distinct', 'regex:'.CosmeticId::PATTERN],
            'changed_at' => ['required', 'date'],
        ]);

        $saveLoadout->execute(
            player: MinecraftPlayer::whereUuid($uuid)->firstOrFail(),
            cosmeticIds: $validated['cosmetic_ids'],
            changedAt: CarbonImmutable::parse($validated['changed_at'])->utc(),
        );

        return response()->noContent();
    }
}
