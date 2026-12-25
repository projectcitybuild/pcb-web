<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Core\Domains\Auditing\Changes\ArrayChange;
use App\Core\Domains\Auditing\Changes\ArrayDiff\WrappedArrayEntry;
use App\Core\Domains\Auditing\Changes\Change;
use Spatie\LaravelData\Data;

class AdminAuditChangeData extends Data
{
    /**
     * @param  list<AdminAuditArrayEntryData>|null  $oldEntries
     * @param  list<AdminAuditArrayEntryData>|null  $newEntries
     */
    public function __construct(
        public string $attribute,
        public string $description,
        public AdminAuditValueData $oldValue,
        public AdminAuditValueData $newValue,
        public ?array $oldEntries,
        public ?array $newEntries,
    ) {}

    public static function fromChange(Change $change, string $attribute, string $description): self
    {
        $entries = fn (array $values): array => array_values(array_map(
            fn (WrappedArrayEntry $entry): AdminAuditArrayEntryData => AdminAuditArrayEntryData::fromEntry($entry),
            $values,
        ));

        return new self(
            attribute: $attribute,
            description: $description,
            oldValue: AdminAuditValueData::fromValue($change->getOldValue()),
            newValue: AdminAuditValueData::fromValue($change->getNewValue()),
            oldEntries: $change instanceof ArrayChange ? $entries($change->getOldValue()) : null,
            newEntries: $change instanceof ArrayChange ? $entries($change->getNewValue()) : null,
        );
    }
}
