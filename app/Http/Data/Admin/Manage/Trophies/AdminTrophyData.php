<?php

namespace App\Http\Data\Admin\Manage\Trophies;

use App\Http\Data\Admin\Manage\Accounts\AdminAccountOptionData;
use App\Models\Trophy;
use Spatie\LaravelData\Data;

class AdminTrophyData extends Data
{
    /**
     * @param  string|null  $event_name  Only if the trophy is not for an event in the events list
     * @param  string  $event_title  Name of the event, from either source
     * @param  string|null  $awarded_on  Date without a time, as YYYY-MM-DD
     */
    public function __construct(
        public int $id,
        public AdminAccountOptionData $account,
        public ?int $event_id,
        public ?string $event_name,
        public string $event_title,
        public ?int $placement,
        public ?string $awarded_on,
    ) {}

    public static function fromModel(Trophy $trophy): self
    {
        return new self(
            id: $trophy->id,
            account: AdminAccountOptionData::fromModel($trophy->account),
            event_id: $trophy->event_id,
            event_name: $trophy->event_name,
            event_title: $trophy->eventTitle(),
            placement: $trophy->placement,
            awarded_on: $trophy->awarded_on?->toDateString(),
        );
    }
}
