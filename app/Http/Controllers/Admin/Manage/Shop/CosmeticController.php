<?php

namespace App\Http\Controllers\Admin\Manage\Shop;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Cosmetics\UseCases\PublishCosmetic;
use App\Domains\Cosmetics\UseCases\SaveCosmeticDraft;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Shop\AdminCosmeticCreatePageData;
use App\Http\Data\Admin\Manage\Shop\AdminCosmeticData;
use App\Http\Data\Admin\Manage\Shop\AdminCosmeticEditPageData;
use App\Http\Data\Admin\Manage\Shop\AdminCosmeticSlotData;
use App\Http\Requests\Admin\Manage\CosmeticRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Cosmetic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

/**
 * Manages the effects that perks can give. A cosmetic cannot be deleted, because players can own it.
 */
class CosmeticController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function __construct(
        private readonly SaveCosmeticDraft $saveCosmeticDraft,
        private readonly PublishCosmetic $publishCosmetic,
    ) {}

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::SHOP_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'key' => 'key',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);
        $slot = CosmeticSlot::tryFrom($request->string('slot')->toString());

        $cosmetics = function () use ($sortableColumns, $sortState, $slot) {
            $query = Cosmetic::with(['latestRevision', 'publishedRevision'])
                ->when($slot !== null, fn ($query) => $query->whereLike('key', addcslashes($slot->value, '_').'.%'));
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'id');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Cosmetics/CosmeticList',
            prop: 'cosmetics',
            paginate: $cosmetics,
            toData: fn (Cosmetic $cosmetic): AdminCosmeticData => AdminCosmeticData::fromModel($cosmetic),
            props: [
                ...$sortState,
                'slots' => array_map(
                    fn (CosmeticSlot $slot): array => ['value' => $slot->value, 'label' => $slot->label()],
                    CosmeticSlot::cases(),
                ),
            ],
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Cosmetics/CosmeticCreate', new AdminCosmeticCreatePageData(
            slots: array_map(AdminCosmeticSlotData::fromSlot(...), CosmeticSlot::cases()),
        ));
    }

    public function store(CosmeticRequest $request): RedirectResponse
    {
        return $this->save($request);
    }

    public function edit(Cosmetic $cosmetic): Response
    {
        $this->requires(WebManagePermission::SHOP_EDIT);

        return $this->inertiaRender('Cosmetics/CosmeticEdit', new AdminCosmeticEditPageData(
            cosmetic: AdminCosmeticData::fromModel($cosmetic),
            slots: [AdminCosmeticSlotData::fromSlot(CosmeticSlot::fromCosmeticId($cosmetic->key))],
        ));
    }

    public function update(CosmeticRequest $request, Cosmetic $cosmetic): RedirectResponse
    {
        return $this->save($request);
    }

    private function save(CosmeticRequest $request): RedirectResponse
    {
        $isPublished = $request->boolean('is_published');

        DB::transaction(function () use ($request, $isPublished): void {
            $draft = $this->saveCosmeticDraft->execute(
                $request->cosmeticKey(),
                $request->validated('name'),
                $request->settings(),
                $request->user(),
            );
            if ($isPublished) {
                $this->publishCosmetic->execute($draft->cosmetic);
            }
        });

        return to_route(RoutesWebAdmin::MANAGE_COSMETICS_INDEX)
            ->with(['success' => $isPublished ? 'Cosmetic published successfully.' : 'Draft saved successfully.']);
    }
}
