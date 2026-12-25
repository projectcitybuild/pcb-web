<?php

namespace App\Http\Controllers\Admin\Review\StaffApplications;

use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Review\AdminReviewDiscussionData;
use App\Models\Account;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StaffApplicationDiscussionMessagesController extends WebController
{
    /**
     * Pages older messages for the Review panel. Authorisation mirrors the Inertia page, so direct requests cannot
     * bypass the discussion rules.
     */
    public function __invoke(
        Request $request,
        StaffApplication $application,
        ReviewDiscussionAccess $reviewDiscussionAccess,
        ReviewDiscussionService $reviewDiscussionService,
    ): JsonResponse {
        /** @var Account $viewer */
        $viewer = $request->user();
        abort_unless($reviewDiscussionAccess->canViewSubject($viewer, $application), 403);

        $discussion = $application->reviewDiscussions()
            ->purpose(ReviewDiscussion::PURPOSE_REVIEW)
            ->firstOrFail();

        return response()->json(
            AdminReviewDiscussionData::fromModel($discussion, $reviewDiscussionService->latestMessages($discussion))->toArray(),
        );
    }
}
