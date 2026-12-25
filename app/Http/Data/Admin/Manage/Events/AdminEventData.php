<?php

namespace App\Http\Data\Admin\Manage\Events;

use App\Models\Event;
use Spatie\LaravelData\Data;

class AdminEventData extends Data
{
    /**
     * @param  string  $starts_on  Date without a time, as YYYY-MM-DD
     * @param  string  $ends_on  Date without a time, as YYYY-MM-DD
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $description,
        public string $starts_on,
        public string $ends_on,
        public int $trophies_count,
    ) {}

    /**
     * @param  Event  $event  Loaded with the number of trophies
     */
    public static function fromModel(Event $event): self
    {
        return new self(
            id: $event->id,
            title: $event->title,
            description: $event->description,
            starts_on: $event->starts_on->toDateString(),
            ends_on: $event->ends_on->toDateString(),
            trophies_count: (int) $event->trophies_count,
        );
    }
}
