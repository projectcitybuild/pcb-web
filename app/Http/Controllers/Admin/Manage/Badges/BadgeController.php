<?php

namespace App\Http\Controllers\Admin\Manage\Badges;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountBadgeData;
use App\Http\Data\Admin\Manage\Badges\AdminBadgeEditPageData;
use App\Http\Requests\Admin\Manage\BadgeRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Badge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class BadgeController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::BADGES_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'display_name' => 'display_name',
            'unicode_icon' => 'unicode_icon',
            'list_hidden' => 'list_hidden',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $badges = function () use ($sortableColumns, $sortState) {
            $query = Badge::withCount('accounts');
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Badges/BadgeList',
            prop: 'badges',
            paginate: $badges,
            toData: fn (Badge $badge): AdminAccountBadgeData => AdminAccountBadgeData::fromModel($badge),
            props: $sortState,
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::BADGES_EDIT);

        return $this->inertiaRender('Badges/BadgeCreate');
    }

    public function store(BadgeRequest $request): RedirectResponse
    {
        Badge::create($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_BADGES_INDEX)
            ->with(['success' => 'Badge created successfully.']);
    }

    public function edit(Badge $badge): Response
    {
        $this->requires(WebManagePermission::BADGES_EDIT);

        return $this->inertiaRender('Badges/BadgeEdit', new AdminBadgeEditPageData(
            badge: AdminAccountBadgeData::fromModel($badge),
        ));
    }

    public function update(BadgeRequest $request, Badge $badge): RedirectResponse
    {
        $badge->update($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_BADGES_INDEX)
            ->with(['success' => 'Badge updated successfully.']);
    }

    public function destroy(Request $request, Badge $badge): RedirectResponse
    {
        $this->requires(WebManagePermission::BADGES_EDIT);

        $badge->delete();

        return to_route(RoutesWebAdmin::MANAGE_BADGES_INDEX)
            ->with(['success' => 'Badge deleted successfully.']);
    }
}
