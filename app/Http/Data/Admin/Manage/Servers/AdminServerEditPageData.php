<?php

namespace App\Http\Data\Admin\Manage\Servers;

use Spatie\LaravelData\Data;

final class AdminServerEditPageData extends Data
{
    public function __construct(
        public AdminServerData $server,
    ) {}
}
