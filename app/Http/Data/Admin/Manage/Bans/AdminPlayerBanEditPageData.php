<?php

namespace App\Http\Data\Admin\Manage\Bans;

use Spatie\LaravelData\Data;

final class AdminPlayerBanEditPageData extends Data
{
    public function __construct(
        public AdminGamePlayerBanData $ban,
    ) {}
}
