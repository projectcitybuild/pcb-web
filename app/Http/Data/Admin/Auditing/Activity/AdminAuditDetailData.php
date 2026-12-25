<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Core\Domains\Auditing\Changes\Change;
use App\Models\Audit;
use Spatie\LaravelData\Data;

class AdminAuditDetailData extends Data
{
    /**
     * @param  list<AdminAuditChangeData>  $changes
     */
    public function __construct(
        public int $id,
        public string $actor,
        public AdminAuditValueData $subject,
        public string $event,
        public string $createdAt,
        public array $changes,
    ) {}

    public static function fromModel(Audit $audit): self
    {
        $description = match ($audit->event) {
            'created' => 'Set',
            'deleted' => 'Removed',
            'restored' => 'Restored',
            default => 'Updated',
        };

        return new self(
            id: $audit->id,
            actor: $audit->user?->getAttribute('username') ?? 'System',
            subject: $audit->auditable
                ? AdminAuditValueData::fromValue($audit->auditable)
                : new AdminAuditValueData(
                    text: ucfirst(class_basename($audit->auditable_type ?? 'Unknown item')).($audit->auditable_id !== null ? ' #'.$audit->auditable_id : ''),
                    href: null,
                    kind: 'value',
                ),
            event: $audit->event,
            createdAt: $audit->created_at->toIso8601String(),
            changes: $audit->processed_changes
                ->map(fn (Change $change, string $attribute): AdminAuditChangeData => AdminAuditChangeData::fromChange($change, $attribute, $description))
                ->values()
                ->all(),
        );
    }
}
