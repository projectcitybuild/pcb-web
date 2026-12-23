<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminBuilderRankApplicationPageData extends Data
{
    /**
     * @param  list<AdminRoleData>  $buildRoles
     */
    public function __construct(
        public AdminBuilderRankApplicationData $application,
        public array $buildRoles,
        public bool $canViewDiscussion,
        public ?AdminReviewDiscussionData $discussion,
    ) {}
}
