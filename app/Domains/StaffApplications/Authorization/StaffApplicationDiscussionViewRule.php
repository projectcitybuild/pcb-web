<?php

namespace App\Domains\StaffApplications\Authorization;

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewDiscussions\Contracts\ReviewDiscussionViewRule;
use App\Models\Account;
use App\Models\StaffApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

final class StaffApplicationDiscussionViewRule implements ReviewDiscussionViewRule
{
    /**
     * Applicants never see their own internal discussion, even when they already hold reviewer permissions.
     */
    public function canView(Account $viewer, Model $discussable): bool
    {
        if (! $discussable instanceof StaffApplication) {
            return false;
        }

        return $discussable->account_id !== $viewer->id
            && Gate::forUser($viewer)->allows('permission', WebReviewPermission::STAFF_APPS_VIEW->value);
    }
}
