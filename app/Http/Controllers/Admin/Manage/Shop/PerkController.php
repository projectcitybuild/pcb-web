<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Perks\UseCases\SavePerk;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminPerkData;
use App\Http\Requests\Admin\Manage\PerkRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Perk;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PerkController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'additional_homes' => 'additional_homes',
            'stacking' => 'stacking',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $perks = function () use ($sortableColumns, $sortState) {
            $query = Perk::with('permissions')->withExists(['grants', 'products']);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'name', 'asc');

            return $query->paginate(50)->through(
                fn (Perk $perk): array => AdminPerkData::fromModel($perk)->toArray(),
            );
        };

        if ($request->wantsJson()) {
            return $perks();
        }

        return $this->inertiaRender('Perks/PerkList', [
            'perks' => Inertia::defer($perks),
            ...$sortState,
        ]);
    }

    public function create()
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Perks/PerkCreate', [
            'allowed_permission_nodes' => config('perks.allowed_permission_nodes'),
        ]);
    }

    public function store(PerkRequest $request, SavePerk $savePerk)
    {
        $savePerk->execute(new Perk, $request->perkAttributes(), $request->permissionNodes());

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk created successfully.']);
    }

    public function edit(Perk $perk)
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        $perk->load('permissions')->loadExists(['grants', 'products']);

        return $this->inertiaRender('Perks/PerkEdit', [
            'perk' => AdminPerkData::fromModel($perk),
            'allowed_permission_nodes' => config('perks.allowed_permission_nodes'),
        ]);
    }

    public function update(PerkRequest $request, Perk $perk, SavePerk $savePerk)
    {
        $savePerk->execute($perk, $request->perkAttributes(), $request->permissionNodes());

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk updated successfully.']);
    }

    public function destroy(Perk $perk)
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        if ($perk->grants()->exists() || $perk->products()->exists()) {
            return back()->withErrors([
                'name' => 'This perk cannot be deleted, because a product includes it or an account was given it.',
            ]);
        }

        $perk->delete();

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk deleted successfully.']);
    }
}
