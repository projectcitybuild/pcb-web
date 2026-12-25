<?php

namespace App\Http\Data\Admin\Manage\Trophies;

use App\Http\Data\Admin\Manage\Events\AdminEventOptionData;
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
