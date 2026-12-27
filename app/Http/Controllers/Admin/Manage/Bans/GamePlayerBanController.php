<?php

namespace App\Http\Controllers\Admin\Manage\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Data\UpdatePlayerBan;
use App\Domains\MinecraftBans\Exceptions\AlreadyBannedException;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Bans\AdminGamePlayerBanData;
use App\Http\Data\Admin\Manage\Bans\AdminPlayerBanEditPageData;
use App\Http\Filters\BannedByPlayerFilter;
use App\Http\Filters\BannedPlayerFilter;
use App\Http\Filters\DateFilter;
use App\Http\Filters\LikeFilter;
use App\Http\Filters\PlayerBanHasExpiryFilter;
use App\Http\Filters\PlayerBanStatusFilter;
use App\Http\Requests\Admin\Manage\PlayerBanRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\GamePlayerBan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Pipeline;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class GamePlayerBanController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function __construct(
        private readonly PlayerBanService $playerBanService,
    ) {}

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::UUID_BANS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'reason' => 'reason',
            'created_at' => 'created_at',
            'expires_at' => 'expires_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $bans = function () use ($request, $sortableColumns, $sortState) {
            $reason = $request->query('reason');

            $reason = is_string($reason) ? $reason : null;

            $query = Pipeline::send(GamePlayerBan::query())
                ->through([
                    new BannedPlayerFilter($request->query('player')),
                    new BannedByPlayerFilter($request->query('banner_uuid')),
                    new LikeFilter('reason', $reason),
                    new PlayerBanStatusFilter($request->query('status')),
                    new PlayerBanHasExpiryFilter($request->query('has_expiry')),
                    new DateFilter('created_at', $request->query('created_at')),
                    new DateFilter('expires_at', $request->query('expires_at')),
                ])
                ->thenReturn()
                ->with('bannedPlayer', 'bannerPlayer', 'unbannerPlayer');

            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'PlayerBans/PlayerBanList',
            prop: 'bans',
            paginate: $bans,
            toData: fn (GamePlayerBan $ban): AdminGamePlayerBanData => AdminGamePlayerBanData::fromModel($ban),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::UUID_BANS_EDIT);

        return $this->inertiaRender('PlayerBans/PlayerBanCreate');
    }

    public function store(PlayerBanRequest $request): RedirectResponse
    {
        $validated = collect($request->validated());

        try {
            $this->playerBanService->store(
                new CreatePlayerBan(
                    bannedUuid: new MinecraftUUID($validated->get('banned_uuid')),
                    bannedAlias: $validated->get('banned_alias'),
                    bannerUuid: optional($validated->get('banner_uuid'), fn ($it) => new MinecraftUUID($it)),
                    bannerAlias: $validated->get('banner_alias'),
                    reason: $validated->get('reason'),
                    additionalInfo: $validated->get('additional_info'),
                    expiresAt: optional($validated->get('expires_at'), fn ($it) => Carbon::parse($it)),
                    createdAt: optional($validated->get('created_at'), fn ($it) => Carbon::parse($it)) ?? now(),
                    unbannedAt: optional($validated->get('unbanned_at'), fn ($it) => Carbon::parse($it)),
                    unbannerUuid: optional($validated->get('unbanner_uuid'), fn ($it) => new MinecraftUUID($it)),
                    unbannerAlias: $validated->get('unbanner_alias'),
                ),
            );
        } catch (AlreadyBannedException $exception) {
            // The API renders this as a JSON 409, which an Inertia form cannot show.
            throw ValidationException::withMessages([
                'banned_uuid' => $exception->getMessage() ?: 'This player is already banned.',
            ]);
        }

        return to_route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX)
            ->with(['success' => 'Ban created successfully.']);
    }

    public function edit(GamePlayerBan $playerBan): Response
    {
        $this->requires(WebManagePermission::UUID_BANS_EDIT);

        $playerBan->load('bannedPlayer', 'bannerPlayer', 'unbannerPlayer');

        return $this->inertiaRender('PlayerBans/PlayerBanEdit', new AdminPlayerBanEditPageData(
            ban: AdminGamePlayerBanData::fromModel($playerBan),
        ));
    }

    public function update(PlayerBanRequest $request, GamePlayerBan $playerBan): RedirectResponse
    {
        $validated = collect($request->validated());

        $this->playerBanService->update(
            new UpdatePlayerBan(
                id: $playerBan->id,
                bannedUuid: new MinecraftUUID($validated->get('banned_uuid')),
                bannedAlias: $validated->get('banned_alias'),
                bannerUuid: optional($validated->get('banner_uuid'), fn ($it) => new MinecraftUUID($it)),
                bannerAlias: $validated->get('banner_alias'),
                reason: $validated->get('reason'),
                additionalInfo: $validated->get('additional_info'),
                expiresAt: optional($validated->get('expires_at'), fn ($it) => Carbon::parse($it)),
                createdAt: Carbon::parse($validated->get('created_at')),
                unbannedAt: optional($validated->get('unbanned_at'), fn ($it) => Carbon::parse($it)),
                unbannerUuid: optional($validated->get('unbanner_uuid'), fn ($it) => new MinecraftUUID($it)),
                unbannerAlias: $validated->get('unbanner_alias'),
                unbanType: UnbanType::tryFrom($validated->get('unban_type')),
            ),
        );

        return to_route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX)
            ->with(['success' => 'Ban updated successfully.']);
    }

    public function destroy(Request $request, GamePlayerBan $playerBan): RedirectResponse
    {
        $this->requires(WebManagePermission::UUID_BANS_EDIT);

        $this->playerBanService->delete(id: $playerBan->id);

        return to_route(RoutesWebAdmin::MANAGE_PLAYER_BANS_INDEX)
            ->with(['success' => 'Ban deleted successfully.']);
    }
}
