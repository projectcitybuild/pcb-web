<?php

namespace App\Http\Controllers\Admin\Manage\Warnings;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Warnings\AdminPlayerWarningData;
use App\Http\Data\Admin\Manage\Warnings\AdminWarningEditPageData;
use App\Http\Requests\Admin\Manage\WarningRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\MinecraftPlayer;
use App\Models\PlayerWarning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class PlayerWarningController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::WARNINGS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'reason' => 'reason',
            'created_at' => 'created_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $warnings = function () use ($sortableColumns, $sortState) {
            $query = PlayerWarning::with('warnedPlayer', 'warnerPlayer');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Warnings/WarningList',
            prop: 'warnings',
            paginate: $warnings,
            toData: fn (PlayerWarning $warning): AdminPlayerWarningData => AdminPlayerWarningData::fromModel($warning),
            props: $sortState,
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::WARNINGS_EDIT);

        return $this->inertiaRender('Warnings/WarningCreate');
    }

    public function store(WarningRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $warnedUuid = MinecraftUUID::tryParse($validated['warned_uuid']);
        $warnedPlayer = MinecraftPlayer::firstOrCreate($warnedUuid, alias: $validated['warned_alias']);
        $validated['warned_player_id'] = $warnedPlayer->id;

        $warnerUuid = MinecraftUUID::tryParse($validated['warner_uuid']);
        $warnerPlayer = MinecraftPlayer::firstOrCreate($warnerUuid, alias: $validated['warner_alias']);
        $validated['warner_player_id'] = $warnerPlayer->id;

        PlayerWarning::create($validated);

        return to_route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX)
            ->with(['success' => 'Warning created successfully.']);
    }

    public function edit(PlayerWarning $warning): Response
    {
        $this->requires(WebManagePermission::WARNINGS_EDIT);

        $warning->load('warnedPlayer', 'warnerPlayer');

        return $this->inertiaRender('Warnings/WarningEdit', new AdminWarningEditPageData(
            warning: AdminPlayerWarningData::fromModel($warning),
        ));
    }

    public function update(WarningRequest $request, PlayerWarning $warning): RedirectResponse
    {
        $validated = $request->validated();

        $warnedUuid = MinecraftUUID::tryParse($validated['warned_uuid']);
        $warnedPlayer = MinecraftPlayer::firstOrCreate($warnedUuid, alias: $validated['warned_alias']);
        $validated['warned_player_id'] = $warnedPlayer->id;

        $warnerUuid = MinecraftUUID::tryParse($validated['warner_uuid']);
        $warnerPlayer = MinecraftPlayer::firstOrCreate($warnerUuid, alias: $validated['warner_alias']);
        $validated['warner_player_id'] = $warnerPlayer->id;

        $warning->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX)
            ->with(['success' => 'Warning updated successfully.']);
    }

    public function destroy(Request $request, PlayerWarning $warning): RedirectResponse
    {
        $this->requires(WebManagePermission::WARNINGS_EDIT);

        $warning->delete();

        return to_route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX)
            ->with(['success' => 'Warning deleted successfully.']);
    }
}
