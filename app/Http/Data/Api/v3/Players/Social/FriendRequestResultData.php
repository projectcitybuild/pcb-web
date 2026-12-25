<?php

namespace App\Http\Data\Api\v3\Players\Social;

use App\Domains\Social\Data\FriendRequestOutcome;
use Spatie\LaravelData\Data;

class FriendRequestResultData extends Data
{
    public function __construct(
        public FriendRequestOutcome $outcome,
    ) {}
}
