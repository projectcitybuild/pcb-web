<?php

namespace App\Http\Data\Api\v3\Players\Social;

use Spatie\LaravelData\Data;

class FriendRequestsData extends Data
{
    /**
     * @param  list<SocialAccountData>  $incoming  Pending requests sent to this player
     * @param  list<SocialAccountData>  $outgoing  Pending requests this player has sent
     */
    public function __construct(
        public array $incoming,
        public array $outgoing,
    ) {}
}
