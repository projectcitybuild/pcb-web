<?php

namespace App\Http\Controllers\Api\v3\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use App\Models\GamePlayerBan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MinecraftPlayerBanController
{
    public function __construct(
        private readonly PlayerBanService $playerBanService,
    ) {}

    /**
     * @response list<MinecraftPlayerBanData>
     */
    public function index(Request $request, MinecraftUUID $uuid): Collection
    {
        $validated = collect($request->validate([
            'only_active' => ['nullable', 'boolean'],
        ]));

        return $this->playerBanService->allForUuid(
            playerUuid: $uuid,
            onlyActive: $validated->get('only_active', false),
        )->map(fn (GamePlayerBan $ban) => MinecraftPlayerBanData::fromModel($ban)->toArray());
    }
}
