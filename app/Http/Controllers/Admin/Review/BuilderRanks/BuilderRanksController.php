<?php

namespace App\Http\Controllers\Admin\Review\BuilderRanks;

use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftBuilderRankApplications\UseCases\ApproveBuildRankApplication;
use App\Domains\MinecraftBuilderRankApplications\UseCases\DenyBuildRankApplication;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Roles\AdminRoleData;
use App\Http\Data\Admin\Review\AdminReviewDiscussionData;
use App\Http\Data\Admin\Review\BuilderRanks\AdminBuilderRankApplicationData;
use App\Http\Data\Admin\Review\BuilderRanks\AdminBuilderRankApplicationPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Response;

class BuilderRanksController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebReviewPermission::BUILD_RANK_APPS_VIEW);

        $statusFilter = $request->string('status')->toString();

        $applications = function () use ($statusFilter) {
            return BuilderRankApplication::query()
                ->when($statusFilter === 'open', fn (Builder $query) => $query->where('status', ApplicationStatus::PENDING->value))
                ->when($statusFilter === 'completed', fn (Builder $query) => $query->where('status', '!=', ApplicationStatus::PENDING->value))
                ->orderbyRaw('FIELD(status, ?) DESC', [ApplicationStatus::PENDING->value])
                ->with('account.minecraftAccount')
                ->orderBy('created_at', 'desc')
                ->paginate(50);
        };

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        return $this->adminList(
            $request,
            component: 'BuilderRankApplications/BuilderRankApplicationList',
            prop: 'applications',
            paginate: $applications,
            toData: fn (BuilderRankApplication $application): AdminBuilderRankApplicationData => AdminBuilderRankApplicationData::fromModel($application, $canViewEmail),
            props: ['filters' => ['status' => $statusFilter]],
        );
    }

    public function show(Request $request, BuilderRankApplication $application, ReviewDiscussionAccess $reviewDiscussionAccess): Response
    {
        $this->requires(WebReviewPermission::BUILD_RANK_APPS_VIEW);

        $application->load(
            'account.minecraftAccount',
            'account.roles',
        );

        $buildRoles = Role::whereBuildType()
            ->get()
            ->map(fn (Role $role): AdminRoleData => AdminRoleData::fromModel($role))
            ->all();

        /** @var Account $viewer */
        $viewer = $request->user();
        $canViewDiscussion = $reviewDiscussionAccess->canViewSubject($viewer, $application);
        $discussion = $canViewDiscussion
            ? $application->reviewDiscussions()->purpose(ReviewDiscussion::PURPOSE_REVIEW)->first()
            : null;

        return $this->inertiaRender(
            'BuilderRankApplications/BuilderRankApplicationShow',
            new AdminBuilderRankApplicationPageData(
                application: AdminBuilderRankApplicationData::fromModel(
                    $application,
                    canViewEmail: $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL),
                ),
                buildRoles: $buildRoles,
                canViewDiscussion: $canViewDiscussion,
                discussion: $discussion === null
                    ? null
                    : AdminReviewDiscussionData::fromModel(
                        $discussion,
                        app(ReviewDiscussionService::class)->latestMessages($discussion),
                    ),
            ),
        );
    }

    public function approve(
        Request $request,
        BuilderRankApplication $application,
        ApproveBuildRankApplication $approveBuildRankApplication,
    ): RedirectResponse {
        $this->requires(WebReviewPermission::BUILD_RANK_APPS_DECIDE);

        $allowedRoles = Role::whereBuildType()->get()
            ->map(fn ($role) => $role->id)
            ->toArray();

        $validated = $request->validate([
            'promote_role' => ['required', Rule::in($allowedRoles)],
        ]);

        $application = $approveBuildRankApplication->execute(
            applicationId: $application->id,
            promoteRoleId: $validated['promote_role'],
        );

        return to_route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application)
            ->with(['success' => 'Application approved and closed']);
    }

    public function deny(
        Request $request,
        BuilderRankApplication $application,
        DenyBuildRankApplication $denyBuildRankApplication,
    ): RedirectResponse {
        $this->requires(WebReviewPermission::BUILD_RANK_APPS_DECIDE);

        $validated = $request->validate([
            'deny_reason' => 'required',
        ]);

        $application = $denyBuildRankApplication->execute(
            applicationId: $application->id,
            denyReason: $validated['deny_reason'],
        );

        return to_route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application)
            ->with(['success' => 'Application denied and closed']);
    }
}
