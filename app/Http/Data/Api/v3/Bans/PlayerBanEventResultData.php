<?php

namespace App\Http\Data\Api\v3\Bans;

use App\Domains\MinecraftBans\Data\PlayerBanEventStatus;
use App\Domains\MinecraftEventBus\Data\MinecraftPlayerBanData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Describes the result of a versioned ban event for the API contract. An applied ban includes the ban, and a stale
 * event includes the current ban state.
 */
final class PlayerBanEventResultData extends Data
{
    public function __construct(
        public PlayerBanEventStatus $status,
        /**
         * @var non-negative-int
         *
         * @format int64
         */
        public int $state_version,
        public Optional|bool $is_banned,
        public Optional|MinecraftPlayerBanData $ban,
    ) {}
}
