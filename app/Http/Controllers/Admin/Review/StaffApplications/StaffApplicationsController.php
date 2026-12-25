<?php

namespace App\Http\Controllers\Admin\Review\StaffApplications;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\UseCases\ApproveStaffApplication;
use App\Domains\StaffApplications\UseCases\DenyStaffApplication;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Review\AdminReviewDiscussionData;
use App\Http\Data\Admin\Review\StaffApplications\AdminStaffApplicationData;
use App\Http\Data\Admin\Review\StaffApplications\AdminStaffApplicationPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

final class StaffApplicationsController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;

    public function index(Request $request): mixed
    {
        $this->requires(WebReviewPermission::STAFF_APPS_VIEW);

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);
        $statusFilter = $request->string('status')->toString();

        $applications = fn () => StaffApplication::query()
            ->when($statusFilter === 'open', fn (Builder $query) => $query->where('status', StaffApplicationStatus::PENDING->value))
            ->when($statusFilter === 'completed', fn (Builder $query) => $query->where('status', '!=', StaffApplicationStatus::PENDING->value))
            ->orderByRaw('status = ? DESC', [StaffApplicationStatus::PENDING->value])
            ->with('account.minecraftAccount')
            ->orderByDesc('created_at')
            ->paginate(50);

        return $this->adminList(
            $request,
            component: 'StaffApplications/StaffApplicationList',
            prop: 'applications',
            paginate: $applications,
            toData: fn (StaffApplication $application): AdminStaffApplicationData => AdminStaffApplicationData::fromModel($application, $canViewEmail),
            props: ['filters' => ['status' => $statusFilter]],
        );
    }

    public function show(
        Request $request,
        StaffApplication $application,
        ReviewDiscussionAccess $reviewDiscussionAccess,
        ReviewDiscussionService $reviewDiscussionService,
    ): Response {
        $this->requires(WebReviewPermission::STAFF_APPS_VIEW);

        $application->load('account.minecraftAccount', 'account.roles');

        /** @var Account $viewer */
        $viewer = $request->user();
        $canViewDiscussion = $reviewDiscussionAccess->canViewSubject($viewer, $application);
        $discussion = $canViewDiscussion
            ? $application->reviewDiscussions()->purpose(ReviewDiscussion::PURPOSE_REVIEW)->first()
            : null;

        return $this->inertiaRender('StaffApplications/StaffApplicationShow', new AdminStaffApplicationPageData(
            application: AdminStaffApplicationData::fromModel(
                $application,
                $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL),
            ),
            canViewDiscussion: $canViewDiscussion,
            canDecide: $this->can(WebReviewPermission::STAFF_APPS_DECIDE),
            discussion: $discussion === null
                ? null
                : AdminReviewDiscussionData::fromModel($discussion, $reviewDiscussionService->latestMessages($discussion)),
        ));
    }

    public function approve(StaffApplication $application, ApproveStaffApplication $approveStaffApplication): RedirectResponse
    {
        $this->requires(WebReviewPermission::STAFF_APPS_DECIDE);

        $approveStaffApplication->execute($application);

        return to_route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application)
            ->with(['success' => 'Application approved and closed']);
    }

    public function deny(Request $request, StaffApplication $application, DenyStaffApplication $denyStaffApplication): RedirectResponse
    {
        $this->requires(WebReviewPermission::STAFF_APPS_DECIDE);

        $validated = $request->validate([
            'deny_reason' => ['required', 'string', 'max:5000'],
        ]);

        $denyStaffApplication->execute($application, $validated['deny_reason']);

        return to_route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application)
            ->with(['success' => 'Application denied and closed']);
    }
}
