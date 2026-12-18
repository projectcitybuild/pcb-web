<?php

namespace App\Domains\ReviewDiscussions\Contracts;

use App\Models\Account;
use Illuminate\Database\Eloquent\Model;

/**
 * Decides whether a viewer may see the internal discussion for a reviewable entity. Each entity supplies its own rule
 * because reviewer permissions and applicant ownership differ between entities.
 */
interface ReviewDiscussionViewRule
{
    public function canView(Account $viewer, Model $discussable): bool;
}
