<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionSocialData')]
class MinecraftConnectionSocialData extends Data
{
    /**
     * @param  list<string>  $blocked_uuids  Hyphenated UUIDs of players in a block relationship
     *                                       with this player, in either direction
     * @param  int  $incoming_friend_requests  Number of pending friend requests sent to this player
     */
    public function __construct(
        public array $blocked_uuids,
        public int $incoming_friend_requests,
    ) {}
}
