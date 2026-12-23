<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Core\Domains\Payment\Data\ProductKind;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Shop\UseCases\SaveProduct;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminProductCreatePageData;
use App\Http\Data\AdminProductData;
use App\Http\Data\AdminProductEditPageData;
use App\Http\Requests\Admin\Manage\ProductRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Perk;
use App\Models\StripeProduct;
use Illuminate\Http\Request;

/**
 * Manages shop products. Donation products are not shown, because they are not managed here.
 *
 * A product cannot be deleted, because a checkout that is still open would then have no matching product.
 */
class ProductController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request)
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'price' => 'unit_amount',
            'is_listed' => 'is_listed',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $products = function () use ($sortableColumns, $sortState) {
            $query = StripeProduct::whereForShop()->with('perks.perk');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'name', 'asc');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Products/ProductList',
            prop: 'products',
            paginate: $products,
            toData: fn (StripeProduct $product): AdminProductData => AdminProductData::fromModel($product),
            props: $sortState,
        );
    }

    public function create()
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Products/ProductCreate', new AdminProductCreatePageData(
            perks: $this->perkOptions(),
        ));
    }

    public function store(ProductRequest $request, SaveProduct $saveProduct)
    {
        $saveProduct->create(
            priceId: $request->validated('price_id'),
            attributes: $request->productAttributes(),
            perks: $request->perks(),
        );

        return to_route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX)
            ->with(['success' => 'Product created successfully.']);
    }

    public function edit(StripeProduct $product)
    {
        $this->requires(WebManagePermission::SHOP_EDIT);
        abort_if($product->kind !== ProductKind::SHOP, 404);

        return $this->inertiaRender('Products/ProductEdit', new AdminProductEditPageData(
            product: AdminProductData::fromModel($product->load('perks.perk')),
            perks: $this->perkOptions(),
        ));
    }

    public function update(ProductRequest $request, StripeProduct $product, SaveProduct $saveProduct)
    {
        abort_if($product->kind !== ProductKind::SHOP, 404);

        $saveProduct->update($product, $request->productAttributes(), $request->perks());

        return to_route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX)
            ->with(['success' => 'Product updated successfully.']);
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
