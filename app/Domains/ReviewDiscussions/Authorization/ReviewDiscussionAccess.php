<?php

namespace App\Domains\ReviewDiscussions\Authorization;

use App\Domains\BuilderRankApplications\Authorization\BuilderRankDiscussionViewRule;
use App\Domains\ReviewDiscussions\Contracts\ReviewDiscussionViewRule;
use App\Domains\StaffApplications\Authorization\StaffApplicationDiscussionViewRule;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Illuminate\Database\Eloquent\Model;

final class ReviewDiscussionAccess
{
    /**
     * @var array<class-string<Model>, class-string<ReviewDiscussionViewRule>>
     */
    private const VIEW_RULES = [
        BuilderRankApplication::class => BuilderRankDiscussionViewRule::class,
        StaffApplication::class => StaffApplicationDiscussionViewRule::class,
    ];

    /**
     * Denies by default: a subject without a registered rule never exposes its discussion.
     */
    public function canViewSubject(Account $viewer, Model $subject): bool
    {
        $ruleClass = self::VIEW_RULES[$subject::class] ?? null;

        return $ruleClass !== null && app($ruleClass)->canView($viewer, $subject);
    }

    public function canView(Account $viewer, ReviewDiscussion $discussion): bool
    {
        $subject = $discussion->discussable;

        return $subject !== null && $this->canViewSubject($viewer, $subject);
    }
}
