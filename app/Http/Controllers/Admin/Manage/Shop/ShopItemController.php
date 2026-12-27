<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\SaveShopItem;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminShopItemCreatePageData;
use App\Http\Data\Admin\Manage\Shop\AdminShopItemData;
use App\Http\Data\Admin\Manage\Shop\AdminShopItemEditPageData;
use App\Http\Requests\Admin\Manage\ShopItemRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Perk;
use App\Models\ShopItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

/**
 * Manages what players can buy with in-game currency. An item cannot be deleted, because purchases refer to it.
 */
class ShopItemController extends WebController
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
            'price' => 'price',
            'is_listed' => 'is_listed',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $items = function () use ($sortableColumns, $sortState) {
            $query = ShopItem::with('perks.perk');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'name', 'asc');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'ShopItems/ShopItemList',
            prop: 'items',
            paginate: $items,
            toData: fn (ShopItem $item): AdminShopItemData => AdminShopItemData::fromModel($item),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('ShopItems/ShopItemCreate', new AdminShopItemCreatePageData(
            perks: $this->perkOptions(),
        ));
    }

    public function store(ShopItemRequest $request, SaveShopItem $saveShopItem): RedirectResponse
    {
        $saveShopItem->execute(new ShopItem, $request->itemAttributes(), $request->perks());

        return to_route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_INDEX)
            ->with(['success' => 'Item created successfully.']);
    }

    public function edit(ShopItem $shopItem): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('ShopItems/ShopItemEdit', new AdminShopItemEditPageData(
            item: AdminShopItemData::fromModel($shopItem->load('perks.perk')),
            perks: $this->perkOptions(),
        ));
    }

    public function update(ShopItemRequest $request, ShopItem $shopItem, SaveShopItem $saveShopItem): RedirectResponse
    {
        $saveShopItem->execute($shopItem, $request->itemAttributes(), $request->perks());

        return to_route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_INDEX)
            ->with(['success' => 'Item updated successfully.']);
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function perkOptions(): array
    {
        return Perk::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Perk $perk): array => [
                'id' => $perk->id,
                'name' => $perk->name,
            ])
            ->all();
    }
}
