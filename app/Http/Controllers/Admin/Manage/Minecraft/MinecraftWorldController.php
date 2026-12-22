<?php

namespace App\Http\Controllers\Admin\Manage\Minecraft;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\MinecraftWorldData;
use App\Http\Requests\Admin\Manage\WorldRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftWorld;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MinecraftWorldController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request)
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

        if (request()->wantsJson()) {
            return $worlds();
        }
        return $this->inertiaRender('Worlds/WorldList', [
            'worlds' => Inertia::defer(fn () => $worlds()->through(
                fn (MinecraftWorld $world): array => MinecraftWorldData::fromModel($world)->toArray(),
            )),
            ...$sortState,
        ]);
    }

    public function create(Request $request)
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

    public function edit(MinecraftWorld $world)
    {
        $this->requires(WebManagePermission::WORLDS_EDIT);

        return $this->inertiaRender('Worlds/WorldEdit', [
            'world' => MinecraftWorldData::fromModel($world),
        ]);
    }

    public function update(WorldRequest $request, MinecraftWorld $world)
    {
        $validated = $request->validated();

        $world->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
            ->with(['success' => 'World updated successfully.']);
    }

    public function destroy(Request $request, MinecraftWorld $world)
    {
        $this->requires(WebManagePermission::WORLDS_EDIT);

        $world->delete();

        return to_route(RoutesWebAdmin::MANAGE_MINECRAFT_WORLDS_INDEX)
            ->with(['success' => 'World '.$world->name.' deleted successfully.']);
    }
}
