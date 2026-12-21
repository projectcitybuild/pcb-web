<?php

namespace App\Http\Controllers\Admin\Manage\Bans;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminGameIPBanData;
use App\Http\Requests\Admin\Manage\IPBanRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\GameIPBan;
use App\Models\MinecraftPlayer;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GameIPBanController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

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
        $ban = GameIPBan::create($this->banAttributes($request));

        IpAddressBanned::dispatch($ban);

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
        $ipBan->update($this->banAttributes($request));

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
     * The validated fields with the banner UUID and alias resolved to a player.
     *
     * @return array<string, mixed>
     */
    private function banAttributes(IPBanRequest $request): array
    {
        $validated = $request->validated();

        $bannerUuid = MinecraftUUID::tryParse($validated['banner_uuid']);
        $bannerPlayer = MinecraftPlayer::firstOrCreate($bannerUuid, alias: $validated['banner_alias']);
        $validated['banner_player_id'] = $bannerPlayer->id;

        return $validated;
    }
}
