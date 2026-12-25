<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Core\Domains\Auditing\Changes\ArrayDiff\WrappedArrayEntry;
use Spatie\LaravelData\Data;

class AdminAuditArrayEntryData extends Data
{
    public function __construct(
        public string $state,
        public string $text,
    ) {}

    public static function fromEntry(WrappedArrayEntry $entry): self
    {
        return new self(
            state: $entry->getStatus()->value,
            text: AdminAuditValueData::fromValue($entry->unwrap())->text,
        );
    }
}
