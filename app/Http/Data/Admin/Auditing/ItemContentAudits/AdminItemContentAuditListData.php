<?php

namespace App\Http\Data\Admin\Auditing\ItemContentAudits;

use App\Models\ItemContentAudit;
use Spatie\LaravelData\Data;

final class AdminItemContentAuditListData extends Data
{
    /**
     * @param  array{uuid: string, name: string|null}  $player
     * @param  array<string, string>  $content_fields
     * @param  list<array{field_path?: string, category: string, severity: string, provider?: string, match_count?: int}>  $findings
     */
    public function __construct(
        public string $id,
        public string $event_id,
        public string $occurred_at,
        public array $player,
        public string $content_type,
        public string $moderation_status,
        public ?string $severity,
        public array $content_fields,
        public array $findings,
    ) {}

    /**
     * @param  array<string, string>  $contentFields
     */
    public static function fromModel(ItemContentAudit $audit, array $contentFields): self
    {
        return new self(
            id: $audit->id,
            event_id: $audit->event_id,
            occurred_at: $audit->occurred_at->toIso8601String(),
            player: [
                'uuid' => $audit->player_uuid,
                'name' => $audit->player_name,
            ],
            content_type: $audit->object_type,
            moderation_status: $audit->moderation_status->value,
            severity: $audit->contentVersion->severity?->value,
            content_fields: $contentFields,
            findings: $audit->contentVersion->findings ?? [],
        );
    }
}
