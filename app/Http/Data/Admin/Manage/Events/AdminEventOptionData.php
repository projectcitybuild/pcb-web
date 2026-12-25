<?php

namespace App\Http\Data\Admin\Manage\Events;

use App\Models\Event;
use Spatie\LaravelData\Data;

/**
 * The least that is needed to pick an event from a list.
 */
class AdminEventOptionData extends Data
{
    public function __construct(
        public int $id,
        public string $title,
    ) {}

    public static function fromModel(Event $event): self
    {
        return new self(
            id: $event->id,
            title: $event->title,
        );
    }
}
