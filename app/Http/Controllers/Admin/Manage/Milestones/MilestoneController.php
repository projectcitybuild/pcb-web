<?php

namespace App\Http\Controllers\Admin\Manage\Milestones;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Milestones\AdminMilestoneCreatePageData;
use App\Http\Data\Admin\Manage\Milestones\AdminMilestoneData;
use App\Http\Data\Admin\Manage\Milestones\AdminMilestoneEditPageData;
use App\Http\Data\Admin\Manage\Milestones\AdminMilestoneTypeData;
use App\Http\Requests\Admin\Manage\MilestoneRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Milestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class MilestoneController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::MILESTONES_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'display_name' => 'display_name',
            'type' => 'type',
            'threshold' => 'threshold',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $milestones = function () use ($sortableColumns, $sortState) {
            $query = Milestone::withCount('accountMilestones');
            if ($sortState['sort'] === null) {
                $query->orderBy('type')->orderBy('threshold');
            } else {
                $this->applyAdminListSort($query, $sortableColumns, $sortState, 'id');
            }

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Milestones/MilestoneList',
            prop: 'milestones',
            paginate: $milestones,
            toData: fn (Milestone $milestone): AdminMilestoneData => AdminMilestoneData::fromModel($milestone),
            props: $sortState,
        );
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::MILESTONES_EDIT);

        return $this->inertiaRender('Milestones/MilestoneCreate', new AdminMilestoneCreatePageData(
            types: AdminMilestoneTypeData::options(),
        ));
    }

    public function store(MilestoneRequest $request): RedirectResponse
    {
        Milestone::create($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX)
            ->with(['success' => 'Milestone created successfully. Accounts that have reached it will get it within an hour.']);
    }

    public function edit(Milestone $milestone): Response
    {
        $this->requires(WebManagePermission::MILESTONES_EDIT);

        return $this->inertiaRender('Milestones/MilestoneEdit', new AdminMilestoneEditPageData(
            milestone: AdminMilestoneData::fromModel($milestone->loadCount('accountMilestones')),
            types: AdminMilestoneTypeData::options(),
        ));
    }

    public function update(MilestoneRequest $request, Milestone $milestone): RedirectResponse
    {
        $milestone->update($request->validated());

        return to_route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX)
            ->with(['success' => 'Milestone updated successfully.']);
    }

    public function destroy(Milestone $milestone): RedirectResponse
    {
        $this->requires(WebManagePermission::MILESTONES_EDIT);

        $milestone->delete();

        return to_route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX)
            ->with(['success' => 'Milestone deleted successfully.']);
    }
}
