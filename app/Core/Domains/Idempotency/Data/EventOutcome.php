<?php

namespace App\Core\Domains\Idempotency\Data;

/**
 * The stored result of an event. A processing outcome has no body or status yet.
 */
final readonly class EventOutcome
{
    /**
     * @param  array<mixed>|null  $body
     */
    public function __construct(
        public ?array $body,
        public ?int $status,
        public bool $replayed = false,
        public bool $processing = false,
    ) {}
}
