<?php

namespace App\Http\Controllers\Admin\Manage\Minecraft;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Minecraft\AdminWarpCreatePageData;
use App\Http\Data\Admin\Manage\Minecraft\AdminWarpData;
use App\Http\Data\Admin\Manage\Minecraft\AdminWarpEditPageData;
use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use App\Http\Requests\Admin\Manage\WarpRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWarp;
use App\Models\MinecraftWorld;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class MinecraftWarpController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;
    use ValidatesCoordinates;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::WARPS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'world_name' => 'world_name',
            'x' => 'x',
            'y' => 'y',
            'z' => 'z',
            'pitch' => 'pitch',
            'yaw' => 'yaw',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $warps = function () use ($sortableColumns, $sortState) {
            $query = MinecraftWarp::with('world');
            $query->addSelect([
                'world_name' => MinecraftWorld::select('name')->whereColumn('minecraft_worlds.id', 'minecraft_warps.world_id'),
            ]);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Warps/WarpList',
            prop: 'warps',
            paginate: $warps,
            toData: fn (MinecraftWarp $warp): AdminWarpData => AdminWarpData::fromModel($warp),
            props: $sortState,
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::WARPS_EDIT);

        return $this->inertiaRender('Warps/WarpCreate', new AdminWarpCreatePageData(
            worlds: MinecraftWorldData::options(),
        ));
    }

    public function store(WarpRequest $request, MinecraftWorldResolver $worlds): RedirectResponse
    {
        $validated = $request->validated();

        MinecraftWarp::create($worlds->withWorldId($validated));

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX)
            ->with(['success' => 'Warp created successfully.']);
    }

    public function edit(MinecraftWarp $warp): Response
    {
        $this->requires(WebManagePermission::WARPS_EDIT);

        return $this->inertiaRender('Warps/WarpEdit', new AdminWarpEditPageData(
            warp: AdminWarpData::fromModel($warp),
            worlds: MinecraftWorldData::options(),
        ));
    }

    public function update(WarpRequest $request, MinecraftWarp $warp, MinecraftWorldResolver $worlds): RedirectResponse
    {
        $validated = $request->validated();

        $warp->update($worlds->withWorldId($validated));

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX)
            ->with(['success' => 'Warp updated successfully.']);
    }

    public function destroy(Request $request, MinecraftWarp $warp): RedirectResponse
    {
        $this->requires(WebManagePermission::WARPS_EDIT);

        $warp->delete();

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WARPS_INDEX)
            ->with(['success' => 'Warp '.$warp->name.' deleted successfully.']);
    }
}
