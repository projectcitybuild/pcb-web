<?php

namespace App\Http\Controllers\Admin\Auditing\ItemContentAudits;

use App\Domains\MinecraftItemContentModeration\Data\ItemContentScanStatus;
use App\Domains\MinecraftItemContentModeration\Data\ItemContentType;
use App\Domains\MinecraftItemContentModeration\LegacyItemContentFields;
use App\Domains\MinecraftItemContentModeration\Queries\ItemContentAuditListQuery;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Auditing\ItemContentAudits\AdminItemContentAuditListData;
use App\Http\Data\Admin\Auditing\ItemContentAudits\AdminItemContentAuditListPageData;
use App\Models\ItemContentAudit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class ItemContentAuditController extends WebController
{
    use RendersAdminApp;

    public function index(Request $request, ItemContentAuditListQuery $auditListQuery): Response
    {
        $filters = array_map(
            fn (mixed $value): string => (string) ($value ?? ''),
            array_merge([
                'player' => '',
                'from' => '',
                'to' => '',
                'content_type' => '',
                'moderation_status' => '',
                'category' => '',
                'severity' => '',
                'content' => '',
            ], $request->validate([
                'player' => ['nullable', 'string', 'max:64'],
                'from' => ['nullable', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
                'content_type' => ['nullable', Rule::enum(ItemContentType::class)],
                'moderation_status' => ['nullable', Rule::enum(ItemContentScanStatus::class)],
                'category' => ['nullable', 'string', 'max:64', 'regex:~\A[a-z0-9_./-]+\z~i'],
                'severity' => ['nullable', Rule::enum(SecurityAlertSeverity::class)],
                'content' => ['nullable', 'string', 'max:200'],
            ])),
        );

        $records = $auditListQuery->paginate($filters)
            ->withQueryString()
            ->through(fn (ItemContentAudit $audit): array => AdminItemContentAuditListData::fromModel(
                $audit,
                $this->contentFields($audit),
            )->toArray());

        return $this->inertiaRender('ItemContentAudits/ItemContentAuditList', new AdminItemContentAuditListPageData(
            records: $records->toArray(),
            filters: $filters,
            contentTypes: array_map(
                fn (ItemContentType $type): string => $type->value,
                ItemContentType::cases(),
            ),
            moderationStatuses: array_map(
                fn (ItemContentScanStatus $status): string => $status->value,
                ItemContentScanStatus::cases(),
            ),
            severities: array_map(
                fn (SecurityAlertSeverity $severity): string => $severity->value,
                SecurityAlertSeverity::cases(),
            ),
        ));
    }

    /**
     * @return array<string, string>
     */
    private function contentFields(ItemContentAudit $audit): array
    {
        $version = $audit->contentVersion;
        if ($version->content_fields !== null) {
            return $version->content_fields;
        }

        return LegacyItemContentFields::from(
            $version->content_type->value,
            $version->content ?? '',
            $audit->metadata ?? [],
        );
    }
}
