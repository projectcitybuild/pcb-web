<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminEventEditPageData extends Data
{
    public function __construct(
        public AdminEventData $event,
    ) {}
}
