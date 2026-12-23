<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminTrophyEditPageData extends Data
{
    /**
     * @param  list<AdminEventOptionData>  $events
     */
    public function __construct(
        public AdminTrophyData $trophy,
        public array $events,
    ) {}
}
