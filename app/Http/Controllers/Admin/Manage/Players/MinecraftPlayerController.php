<?php

namespace App\Http\Controllers\Admin\Manage\Players;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\UseCases\LookupMinecraftUUID;
use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Players\AdminPlayerData;
use App\Http\Data\Admin\Manage\Players\AdminPlayerListData;
use App\Http\Data\Admin\Manage\Players\AdminPlayerPageData;
use App\Http\Filters\LikeFilter;
use App\Http\Requests\Admin\Manage\PlayerRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Pipeline;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class MinecraftPlayerController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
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

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Players/PlayerList',
            prop: 'players',
            paginate: $players,
            toData: fn (MinecraftPlayer $player): AdminPlayerListData => AdminPlayerListData::fromModel($player),
            props: $sortState,
        );
    }

    public function show(MinecraftPlayer $player): Response
    {
        $this->requires(WebManagePermission::PLAYERS_VIEW);

        $player->load(['account'])->loadCount('votes');

        return $this->inertiaRender('Players/PlayerShow', new AdminPlayerPageData(
            player: AdminPlayerData::fromModel($player),
        ));
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        return $this->inertiaRender('Players/PlayerCreate');
    }

    public function store(
        PlayerRequest $request,
        LookupMinecraftUUID $lookupMinecraftUUID,
        ChangePlayerAccount $changePlayerAccount,
    ): RedirectResponse {
        $validated = $request->validated();

        $uuid = MinecraftUUID::tryParse($validated['uuid']);

        $lookup = $lookupMinecraftUUID->fetch($uuid);
        if ($lookup === null) {
            throw ValidationException::withMessages([
                'uuid' => 'Could not find Minecraft account matching this UUID',
            ]);
        }

        $player = MinecraftPlayer::firstOrNew(['uuid' => $uuid->trimmed()])
            ->fill(['alias' => $validated['alias']]);
        $accountId = $this->accountId($validated);
        $this->authorizeAccountChange($player, $accountId);
        $changePlayerAccount->execute($player, $accountId);

        return to_route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player)
            ->with(['success' => 'Player created successfully.']);
    }

    public function edit(MinecraftPlayer $player): Response
    {
        $this->requires(WebManagePermission::PLAYERS_EDIT);

        return $this->inertiaRender('Players/PlayerEdit', new AdminPlayerPageData(
            player: AdminPlayerData::fromModel($player),
        ));
    }

    public function update(PlayerRequest $request, MinecraftPlayer $player, ChangePlayerAccount $changePlayerAccount): RedirectResponse
    {
        $validated = $request->validated();
        // Players are stored and looked up by trimmed UUID, so a dashed UUID would no longer match the player.
        $validated['uuid'] = (new MinecraftUUID($validated['uuid']))->trimmed();

        $player->fill(Arr::except($validated, 'account_id'));
        $accountId = array_key_exists('account_id', $validated) ? $this->accountId($validated) : $player->account_id;
        $this->authorizeAccountChange($player, $accountId);
        $changePlayerAccount->execute($player, $accountId);

        return to_route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player)
            ->with(['success' => 'Player updated successfully.']);
    }

    /**
     * Whoever plays with the UUID gets the roles of the account, so changing the UUID counts as changing the account.
     */
    private function authorizeAccountChange(MinecraftPlayer $player, ?int $accountId): void
    {
        if ($player->account_id === $accountId && ! $player->isDirty('uuid')) {
            return;
        }

        $this->requiresAdminForStaff($player->account);
        $this->requiresAdminForStaff(Account::find($accountId));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function accountId(array $validated): ?int
    {
        return isset($validated['account_id']) ? (int) $validated['account_id'] : null;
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
