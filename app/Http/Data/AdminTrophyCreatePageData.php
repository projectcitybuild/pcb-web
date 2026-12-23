<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminTrophyCreatePageData extends Data
{
    /**
     * @param  list<AdminEventOptionData>  $events
     * @param  AdminAccountOptionData|null  $account  Already chosen when the form opens
     * @param  int|null  $event_id  Already chosen when the form opens
     */
    public function __construct(
        public array $events,
        public ?AdminAccountOptionData $account,
        public ?int $event_id,
    ) {}
}
