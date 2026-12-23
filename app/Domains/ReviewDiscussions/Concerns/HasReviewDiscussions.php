<?php

namespace App\Domains\ReviewDiscussions\Concerns;

use App\Models\ReviewDiscussion;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasReviewDiscussions
{
    /** @return MorphMany<ReviewDiscussion, $this> */
    public function reviewDiscussions(): MorphMany
    {
        return $this->morphMany(ReviewDiscussion::class, 'discussable');
    }
}
