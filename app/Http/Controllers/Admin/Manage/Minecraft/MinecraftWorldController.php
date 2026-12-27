<?php

namespace App\Http\Controllers\Admin\Manage\Minecraft;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Minecraft\AdminWorldEditPageData;
use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use App\Http\Requests\Admin\Manage\WorldRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWorld;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class MinecraftWorldController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::WORLDS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'uuid' => 'uuid',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $worlds = function () use ($sortableColumns, $sortState) {
            $query = MinecraftWorld::query();
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Worlds/WorldList',
            prop: 'worlds',
            paginate: $worlds,
            toData: fn (MinecraftWorld $world): MinecraftWorldData => MinecraftWorldData::fromModel($world),
            props: $sortState,
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::WORLDS_EDIT);

        return $this->inertiaRender('Worlds/WorldCreate');
    }

    public function store(WorldRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        MinecraftWorld::create($validated);

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
            ->with(['success' => 'World created successfully.']);
    }

    public function edit(MinecraftWorld $world): Response
    {
        $this->requires(WebManagePermission::WORLDS_EDIT);

        return $this->inertiaRender('Worlds/WorldEdit', new AdminWorldEditPageData(
            world: MinecraftWorldData::fromModel($world),
        ));
    }

    public function update(WorldRequest $request, MinecraftWorld $world): RedirectResponse
    {
        $validated = $request->validated();

        $world->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
            ->with(['success' => 'World updated successfully.']);
    }

    public function destroy(Request $request, MinecraftWorld $world): RedirectResponse
    {
        $this->requires(WebManagePermission::WORLDS_EDIT);

        $name = $world->name;

        // Homes, warps and recorded activity refer to the world, so only its name can be removed.
        if ($world->isReferenced()) {
            $world->update(['name' => MinecraftWorld::placeholderName($world->uuid)]);

            return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
                ->with(['success' => 'World '.$name.' is in use, so only its name was removed.']);
        }

        $world->delete();

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
            ->with(['success' => 'World '.$name.' deleted successfully.']);
    }
}
