<?php

namespace App\Http\Controllers\Admin\Review;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewQueue\OldestPendingReviewItems;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Review\AdminReviewHomePageData;
use App\Http\Data\Admin\Review\ReviewHomeOldestPendingData;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Inertia\Response;

class HomeController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function __invoke(Request $request, OldestPendingReviewItems $oldestPending): Response
    {
        $this->requires('web.review.*');

        return $this->inertiaRender('Home', new AdminReviewHomePageData(
            oldestPending: new ReviewHomeOldestPendingData(
                pending_appeals: $this->oldestIfPermitted(
                    WebReviewPermission::BAN_APPEALS_VIEW,
                    fn () => $oldestPending->banAppeal(),
                ),
                pending_build_rank_apps: $this->oldestIfPermitted(
                    WebReviewPermission::BUILD_RANK_APPS_VIEW,
                    fn () => $oldestPending->builderRankApplication(),
                ),
                pending_player_reports: $this->oldestIfPermitted(
                    WebReviewPermission::PLAYER_REPORTS_VIEW,
                    fn () => $oldestPending->playerReport(includeAdministratorOnly: $request->user()->isAdmin()),
                ),
                pending_security_alerts: $this->oldestIfPermitted(
                    WebReviewPermission::SECURITY_ALERTS_VIEW,
                    fn () => $oldestPending->securityAlert(),
                ),
                pending_staff_apps: $this->oldestIfPermitted(
                    WebReviewPermission::STAFF_APPS_VIEW,
                    fn () => $oldestPending->staffApplication(),
                ),
            ),
        ));
    }

    /**
     * Only queries a queue the viewer may open, so the dashboard never hints at hidden queues.
     *
     * @param  Closure(): ?CarbonImmutable  $oldest
     */
    private function oldestIfPermitted(WebReviewPermission $permission, Closure $oldest): ?string
    {
        return $this->can($permission) ? $oldest()?->toIso8601String() : null;
    }
}
