<?php

namespace App\Http\Controllers\Admin\Manage\Homes;

use App\Core\Domains\MinecraftCoordinate\MinecraftCoordinate;
use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftHomes\Exceptions\HomeLimitReachedException;
use App\Domains\MinecraftHomes\Services\HomeService;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Homes\AdminHomeCreatePageData;
use App\Http\Data\Admin\Manage\Homes\AdminHomeEditPageData;
use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use App\Http\Data\Api\v3\Players\Homes\MinecraftHomeData;
use App\Http\Requests\Admin\Manage\HomeRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWorld;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class HomeController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;
    use ValidatesCoordinates;

    public function __construct(
        private readonly HomeService $homeService,
    ) {}

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::HOMES_VIEW);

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

        $homes = function () use ($sortableColumns, $sortState) {
            $query = MinecraftHome::with('player', 'world');
            $query->addSelect([
                'world_name' => MinecraftWorld::select('name')->whereColumn('minecraft_worlds.id', 'minecraft_homes.world_id'),
            ]);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Homes/HomeList',
            prop: 'homes',
            paginate: $homes,
            toData: fn (MinecraftHome $home): MinecraftHomeData => MinecraftHomeData::fromModel($home),
            props: $sortState,
        );
    }

    public function create(Request $request)
    {
        $this->requires(WebManagePermission::HOMES_EDIT);

        return $this->inertiaRender('Homes/HomeCreate', new AdminHomeCreatePageData(
            worlds: MinecraftWorldData::options(),
        ));
    }

    public function store(HomeRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $player = MinecraftPlayer::firstOrCreate(
            uuid: new MinecraftUUID($validated['player_uuid']),
            alias: $validated['player_alias'],
        );

        try {
            $this->homeService->create(
                player: $player,
                coordinate: MinecraftCoordinate::fromValidatedRequest($validated),
                name: $validated['name'],
            );
        } catch (HomeLimitReachedException $e) {
            throw ValidationException::withMessages([
                'error' => [$e->getMessage()],
            ]);
        }

        return to_route(RoutesWebAdmin::MANAGE_HOMES_INDEX)
            ->with(['success' => 'Home created successfully.']);
    }

    public function edit(MinecraftHome $home)
    {
        $this->requires(WebManagePermission::HOMES_EDIT);

        $home->load('player');

        return $this->inertiaRender('Homes/HomeEdit', new AdminHomeEditPageData(
            home: MinecraftHomeData::fromModel($home),
            worlds: MinecraftWorldData::options(),
        ));
    }

    public function update(HomeRequest $request, MinecraftHome $home)
    {
        $validated = $request->validated();

        $player = MinecraftPlayer::firstOrCreate(
            uuid: new MinecraftUUID($validated['player_uuid']),
            alias: $validated['player_alias'],
        );

        try {
            $this->homeService->update(
                home: $home,
                player: $player,
                coordinate: MinecraftCoordinate::fromValidatedRequest($validated),
                name: $validated['name'],
            );
        } catch (HomeLimitReachedException $e) {
            throw ValidationException::withMessages([
                'error' => [$e->getMessage()],
            ]);
        }

        return to_route(RoutesWebAdmin::MANAGE_HOMES_INDEX)
            ->with(['success' => 'Home updated successfully.']);
    }

    public function destroy(Request $request, MinecraftHome $home)
    {
        $this->requires(WebManagePermission::HOMES_EDIT);

        $home->delete();

        return to_route(RoutesWebAdmin::MANAGE_HOMES_INDEX)
            ->with(['success' => 'Home '.$home->name.' deleted successfully.']);
    }
}
