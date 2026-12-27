<?php

namespace App\Http\Controllers\Api\v3\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\Pagination\HasPaginatedApi;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Players\MinecraftPlayerTeleportData;
use App\Http\Middleware\RequireServerToken;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The teleport history of a player on the server that asks for it. Worlds only exist on their own server, so a player
 * cannot go back to a location on a different one.
 */
final class MinecraftPlayerTeleportController extends ApiController
{
    use HasPaginatedApi;

    /**
     * @response array{
     *     current_page: int,
     *     data: list<MinecraftPlayerTeleportData>,
     *     first_page_url: string|null,
     *     from: int|null,
     *     last_page_url: string|null,
     *     last_page: int,
     *     links: list<array{url: string|null, label: string, active: bool}>,
     *     next_page_url: string|null,
     *     path: string|null,
     *     per_page: int,
     *     prev_page_url: string|null,
     *     to: int|null,
     *     total: int
     * }
     */
    #[QueryParameter('page', type: 'int')]
    public function index(Request $request, MinecraftUUID $minecraftUUID): array
    {
        $validated = $request->validate([
            ...$this->paginationRules,
        ]);

        return $this->paginatedData(
            $this->history($request, $minecraftUUID)
                ->orderByDesc('teleported_at')
                ->orderByDesc('id')
                ->paginate($this->pageSize($validated)),
            MinecraftPlayerTeleportData::class,
        );
    }

    public function show(
        Request $request,
        MinecraftUUID $minecraftUUID,
        string $teleportId,
    ): MinecraftPlayerTeleportData {
        return MinecraftPlayerTeleportData::fromModel(
            $this->history($request, $minecraftUUID)->findOrFail($teleportId),
        );
    }

    /** @return Builder<MinecraftPlayerTeleport> */
    private function history(Request $request, MinecraftUUID $minecraftUUID): Builder
    {
        $player = MinecraftPlayer::whereUuid($minecraftUUID)->firstOrFail();

        return MinecraftPlayerTeleport::query()
            ->with(['fromWorld:id,uuid', 'toWorld:id,uuid'])
            ->where('player_id', $player->id)
            ->where('server_id', $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE));
    }
}
