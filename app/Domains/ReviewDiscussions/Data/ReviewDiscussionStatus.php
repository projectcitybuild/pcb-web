<?php

namespace App\Domains\ReviewDiscussions\Data;

enum ReviewDiscussionStatus: string
{
    case CREATING = 'creating';
    case ACTIVE = 'active';
    case ARCHIVED = 'archived';
    case DELETED = 'deleted';
    case FAILED = 'failed';
}
