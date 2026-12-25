<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Http\Routes\RoutesWebAdmin;
use App\Models\Audit;
use Spatie\LaravelData\Data;

class AdminAuditListEntryData extends Data
{
    public function __construct(
        public int $id,
        public string $actor,
        public string $action,
        public string $event,
        public string $subject,
        public string $createdAt,
        public string $showUrl,
    ) {}

    public static function fromModel(Audit $audit): self
    {
        $subjectType = $audit->auditable
            ? class_basename($audit->auditable)
            : ucfirst(class_basename($audit->auditable_type ?? 'Unknown item'));

        return new self(
            id: $audit->id,
            actor: $audit->user?->getAttribute('username') ?? 'System',
            action: $audit->human_action,
            event: $audit->event,
            subject: $subjectType.($audit->auditable_id !== null ? ' #'.$audit->auditable_id : ''),
            createdAt: $audit->created_at->toIso8601String(),
            showUrl: route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit),
        );
    }
}
