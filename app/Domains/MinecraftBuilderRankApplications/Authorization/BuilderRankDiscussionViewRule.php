<?php

namespace App\Domains\MinecraftBuilderRankApplications\Authorization;

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewDiscussions\Contracts\ReviewDiscussionViewRule;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class BuilderRankDiscussionViewRule implements ReviewDiscussionViewRule
{
    /**
     * Applicants never see their own internal discussion, even when they also hold architect permissions.
     */
    public function canView(Account $viewer, Model $discussable): bool
    {
        if (! $discussable instanceof BuilderRankApplication) {
            return false;
        }

        return $discussable->account_id !== $viewer->id
            && Gate::forUser($viewer)->allows('permission', WebReviewPermission::BUILD_RANK_APPS_VIEW->value);
    }
}
