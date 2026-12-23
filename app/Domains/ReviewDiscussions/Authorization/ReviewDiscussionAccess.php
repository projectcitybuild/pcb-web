<?php

namespace App\Domains\ReviewDiscussions\Authorization;

use App\Domains\ReviewDiscussions\Contracts\ReviewDiscussionViewRule;
use App\Models\Account;
use App\Models\ReviewDiscussion;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Database\Eloquent\Model;

/**
 * A singleton, because each domain with discussions registers its rule here when the app starts.
 */
#[Singleton]
final class ReviewDiscussionAccess
{
    /**
     * @var array<class-string<Model>, class-string<ReviewDiscussionViewRule>>
     */
    private array $viewRules = [];

    /**
     * @param  class-string<Model>  $subject
     * @param  class-string<ReviewDiscussionViewRule>  $viewRule
     */
    public function registerViewRule(string $subject, string $viewRule): void
    {
        $this->viewRules[$subject] = $viewRule;
    }

    /**
     * Denies by default: a subject without a registered rule never exposes its discussion.
     */
    public function canViewSubject(Account $viewer, Model $subject): bool
    {
        $ruleClass = $this->viewRules[$subject::class] ?? null;

        return $ruleClass !== null && app($ruleClass)->canView($viewer, $subject);
    }

    public function canView(Account $viewer, ReviewDiscussion $discussion): bool
    {
        $subject = $discussion->discussable;

        return $subject !== null && $this->canViewSubject($viewer, $subject);
    }
}
