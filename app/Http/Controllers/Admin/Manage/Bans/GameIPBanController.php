<?php

namespace App\Http\Controllers\Admin\Manage\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreateIPBan;
use App\Domains\MinecraftBans\Data\UpdateIPBan;
use App\Domains\MinecraftBans\Exceptions\AlreadyBannedException;
use App\Domains\MinecraftBans\Services\IPBanService;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Bans\AdminGameIPBanData;
use App\Http\Data\Admin\Manage\Bans\AdminIPBanEditPageData;
use App\Http\Requests\Admin\Manage\IPBanRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\GameIPBan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class GameIPBanController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function __construct(
        private readonly IPBanService $ipBanService,
    ) {}

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::IP_BANS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'ip_address' => 'ip_address',
            'reason' => 'reason',
            'created_at' => 'created_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $bans = function () use ($sortableColumns, $sortState) {
            $query = GameIPBan::with('bannerPlayer');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'IPBans/IPBanList',
            prop: 'bans',
            paginate: $bans,
            toData: fn (GameIPBan $ban): AdminGameIPBanData => AdminGameIPBanData::fromModel($ban),
            props: $sortState,
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::IP_BANS_EDIT);

        return $this->inertiaRender('IPBans/IPBanCreate');
    }

    public function store(IPBanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->ipBanService->create(new CreateIPBan(
                ip: $validated['ip_address'],
                reason: $validated['reason'],
                bannerUuid: new MinecraftUUID($validated['banner_uuid']),
                bannerAlias: $validated['banner_alias'],
                createdAt: Carbon::parse($validated['created_at']),
            ));
        } catch (AlreadyBannedException $exception) {
            throw $this->alreadyBanned($exception);
        }

        return to_route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX)
            ->with(['success' => 'Ban created successfully']);
    }

    public function edit(GameIPBan $ipBan): Response
    {
        $this->requires(WebManagePermission::IP_BANS_EDIT);

        $ipBan->load('bannerPlayer');

        return $this->inertiaRender('IPBans/IPBanEdit', new AdminIPBanEditPageData(
            ban: AdminGameIPBanData::fromModel($ipBan),
        ));
    }

    public function update(IPBanRequest $request, GameIPBan $ipBan): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $this->ipBanService->update(new UpdateIPBan(
                id: $ipBan->id,
                ip: $validated['ip_address'],
                reason: $validated['reason'],
                bannerUuid: new MinecraftUUID($validated['banner_uuid']),
                bannerAlias: $validated['banner_alias'],
                createdAt: Carbon::parse($validated['created_at']),
            ));
        } catch (AlreadyBannedException $exception) {
            throw $this->alreadyBanned($exception);
        }

        return to_route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX)
            ->with(['success' => 'Ban updated successfully']);
    }

    public function destroy(Request $request, GameIPBan $ipBan): RedirectResponse
    {
        $this->requires(WebManagePermission::IP_BANS_EDIT);

        $ipBan->delete();

        return to_route(RoutesWebAdmin::MANAGE_IP_BANS_INDEX)
            ->with(['success' => 'Ban deleted successfully']);
    }

    /**
     * The API renders the exception as a JSON 409, which an Inertia form cannot show.
     */
    private function alreadyBanned(AlreadyBannedException $exception): ValidationException
    {
        return ValidationException::withMessages(['ip_address' => $exception->getMessage()]);
    }
}
