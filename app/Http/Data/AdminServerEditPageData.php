<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminServerEditPageData extends Data
{
    public function __construct(
        public AdminServerData $server,
    ) {}
}
