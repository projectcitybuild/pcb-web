<?php

namespace App\Http\Controllers\Admin\Manage\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Bans\Data\CreateIPBan;
use App\Domains\Bans\Data\UpdateIPBan;
use App\Domains\Bans\Exceptions\AlreadyBannedException;
use App\Domains\Bans\Services\IPBanService;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminGameIPBanData;
use App\Http\Requests\Admin\Manage\IPBanRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\GameIPBan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class GameIPBanController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function __construct(
        private readonly IPBanService $ipBanService,
    ) {}

    public function index(Request $request)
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

        if (request()->wantsJson()) {
            return $bans();
        }
        return $this->inertiaRender('IPBans/IPBanList', [
            'bans' => Inertia::defer(fn () => $bans()->through(
                fn (GameIPBan $ban): array => AdminGameIPBanData::fromModel($ban)->toArray(),
            )),
            ...$sortState,
        ]);
    }

    public function create(Request $request)
    {
        $this->requires(WebManagePermission::IP_BANS_EDIT);

        return $this->inertiaRender('IPBans/IPBanCreate');
    }

    public function store(IPBanRequest $request)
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

    public function edit(GameIPBan $ipBan)
    {
        $this->requires(WebManagePermission::IP_BANS_EDIT);

        $ipBan->load('bannerPlayer');

        return $this->inertiaRender('IPBans/IPBanEdit', [
            'ban' => AdminGameIPBanData::fromModel($ipBan),
        ]);
    }

    public function update(IPBanRequest $request, GameIPBan $ipBan)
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

    public function destroy(Request $request, GameIPBan $ipBan)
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
