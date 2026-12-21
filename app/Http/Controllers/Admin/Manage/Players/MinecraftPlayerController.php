<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\UseCases\LookupMinecraftUUID;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\MinecraftPlayerData;
use App\Http\Filters\LikeFilter;
use App\Http\Requests\Admin\Manage\PlayerRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Pipeline;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MinecraftPlayerController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::PLAYERS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'uuid' => 'uuid',
            'alias' => 'alias',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
            'last_seen_at' => 'last_seen_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $players = function () use ($request, $sortableColumns, $sortState) {
            $pipes = [
                new LikeFilter('alias', $request->query->get('alias')),
                new LikeFilter('uuid', $request->query->get('uuid')),
            ];
            $query = Pipeline::send(MinecraftPlayer::query())
                ->through($pipes)
                ->thenReturn()
                ->with(['account']);

            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50)->withQueryString();
        };

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);
        $transformedPlayers = fn () => $players()->through(
            fn (MinecraftPlayer $player): array => MinecraftPlayerData::fromModel($player, $canViewEmail)->toArray(),
        );

        if (request()->wantsJson()) {
            return $transformedPlayers();
        }
        return $this->inertiaRender('Players/PlayerList', [
            'players' => Inertia::defer($transformedPlayers),
            ...$sortState,
        ]);
    }

    public function show(MinecraftPlayer $player)
    {
        $this->requires(WebManagePermission::PLAYERS_VIEW);

        $player->load(['account'])->loadCount('votes');

        return $this->inertiaRender('Players/PlayerShow', [
            'player' => MinecraftPlayerData::fromModel($player, $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)),
        ]);
    }

    public function create()
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        return $this->inertiaRender('Players/PlayerCreate');
    }

    public function store(PlayerRequest $request, LookupMinecraftUUID $lookupMinecraftUUID)
    {
        $validated = $request->validated();

        $uuid = MinecraftUUID::tryParse($validated['uuid']);

        $lookup = $lookupMinecraftUUID->fetch($uuid);
        if ($lookup === null) {
            throw ValidationException::withMessages([
                'uuid' => 'Could not find Minecraft account matching this UUID',
            ]);
        }

        $player = MinecraftPlayer::updateOrCreate(
            [
                'uuid' => $uuid->trimmed(),
            ], [
                'alias' => $validated['alias'],
                'account_id' => $validated['account_id'] ?? null,
            ],
        );

        return to_route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player)
            ->with(['success' => 'Player created successfully.']);
    }

    public function edit(MinecraftPlayer $player)
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        return $this->inertiaRender('Players/PlayerEdit', [
            'player' => MinecraftPlayerData::fromModel($player),
        ]);
    }

    public function update(PlayerRequest $request, MinecraftPlayer $player)
    {
        $validated = $request->validated();
        // Players are stored and looked up by trimmed UUID, so a dashed UUID would no longer match the player.
        $validated['uuid'] = (new MinecraftUUID($validated['uuid']))->trimmed();

        $player->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player)
            ->with(['success' => 'Player updated successfully.']);
    }

    public function updateConnectionFlag(Request $request, MinecraftPlayer $player): JsonResponse
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        $validated = $request->validate([
            'connection_flagged' => ['required', 'boolean'],
        ]);

        $player->update($validated);

        return response()->json([
            'connection_flagged' => $player->connection_flagged,
        ]);
    }
}
