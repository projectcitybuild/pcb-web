<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminStaffApplicationPageData extends Data
{
    public function __construct(
        public AdminStaffApplicationData $application,
        public bool $canViewDiscussion,
        public bool $canDecide,
        public ?AdminReviewDiscussionData $discussion,
    ) {}
}
