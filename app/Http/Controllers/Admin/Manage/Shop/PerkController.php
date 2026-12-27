<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Perks\UseCases\SavePerk;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminPerkCreatePageData;
use App\Http\Data\Admin\Manage\Shop\AdminPerkData;
use App\Http\Data\Admin\Manage\Shop\AdminPerkEditPageData;
use App\Http\Requests\Admin\Manage\PerkRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Cosmetic;
use App\Models\Perk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class PerkController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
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
            $query = Perk::with(['permissions', 'cosmetics'])->withExists(['grants', 'shopItems']);
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'name', 'asc');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Perks/PerkList',
            prop: 'perks',
            paginate: $perks,
            toData: fn (Perk $perk): AdminPerkData => AdminPerkData::fromModel($perk),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Perks/PerkCreate', new AdminPerkCreatePageData(
            allowed_permission_nodes: config('perks.allowed_permission_nodes'),
            cosmetics: $this->cosmeticOptions(new Perk),
        ));
    }

    public function store(PerkRequest $request, SavePerk $savePerk): RedirectResponse
    {
        $savePerk->execute(new Perk, $request->perkAttributes(), $request->permissionNodes(), $request->cosmeticIds());

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk created successfully.']);
    }

    public function edit(Perk $perk): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        $perk->load(['permissions', 'cosmetics'])->loadExists(['grants', 'shopItems']);

        return $this->inertiaRender('Perks/PerkEdit', new AdminPerkEditPageData(
            perk: AdminPerkData::fromModel($perk),
            allowed_permission_nodes: config('perks.allowed_permission_nodes'),
            cosmetics: $this->cosmeticOptions($perk),
        ));
    }

    public function update(PerkRequest $request, Perk $perk, SavePerk $savePerk): RedirectResponse
    {
        $savePerk->execute($perk, $request->perkAttributes(), $request->permissionNodes(), $request->cosmeticIds());

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk updated successfully.']);
    }

    public function destroy(Perk $perk): RedirectResponse
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        if ($perk->grants()->exists() || $perk->shopItems()->exists()) {
            return back()->withErrors([
                'name' => 'This perk cannot be deleted, because a shop item includes it or an account was given it.',
            ]);
        }

        $perk->delete();

        return to_route(RoutesWebAdmin::MANAGE_PERKS_INDEX)
            ->with(['success' => 'Perk deleted successfully.']);
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function cosmeticOptions(Perk $perk): array
    {
        return Cosmetic::grantableBy($perk)
            ->with('publishedRevision')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Cosmetic $cosmetic): array => [
                'id' => $cosmetic->id,
                'name' => CosmeticSlot::fromCosmeticId($cosmetic->key)->label().": {$cosmetic->publishedRevision->name}",
            ])
            ->all();
    }
}
