<?php

namespace App\Http\Data;

use App\Domains\Social\Data\FriendRequestOutcome;
use Spatie\LaravelData\Data;

class FriendRequestResultData extends Data
{
    public function __construct(
        public FriendRequestOutcome $outcome,
    ) {}
}
