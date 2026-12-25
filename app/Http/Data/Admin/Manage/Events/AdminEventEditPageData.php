<?php

namespace App\Http\Data\Admin\Manage\Events;

use Spatie\LaravelData\Data;

final class AdminEventEditPageData extends Data
{
    public function __construct(
        public AdminEventData $event,
    ) {}
}
