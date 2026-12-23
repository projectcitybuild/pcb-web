<?php

namespace App\Domains\MinecraftBans\Data;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use Carbon\Carbon;

class UpdateIPBan
{
    public function __construct(
        public readonly int $id,
        public readonly string $ip,
        public readonly string $reason,
        public readonly MinecraftUUID $bannerUuid,
        public readonly string $bannerAlias,
        public readonly Carbon $createdAt,
    ) {}
}
