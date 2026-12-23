<?php

namespace App\Domains\Bans\UseCases;

use App\Domains\Bans\Services\PlayerBanService;
use App\Models\GamePlayerBan;

final class ExpireExpiredPlayerBans
{
    public function __construct(
        private readonly PlayerBanService $playerBanService,
    ) {}

    public function execute(): void
    {
        GamePlayerBan::whereNull('unbanned_at')
            ->where('expires_at', '<=', now())
            ->with('bannedPlayer')
            ->lazyById(100)
            ->each(fn (GamePlayerBan $ban) => $this->playerBanService->expire($ban));
    }
}
