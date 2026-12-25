<?php

namespace App\Http\Controllers\Admin\Auditing;

use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Auditing\Activity\AdminAuditDetailData;
use App\Http\Data\Admin\Auditing\Activity\AdminAuditListEntryData;
use App\Http\Data\Admin\Auditing\Activity\AdminAuditListPageData;
use App\Http\Data\Admin\Auditing\Activity\AdminAuditPageData;
use App\Http\Data\Admin\Auditing\Activity\AdminAuditTypeData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Audit;
use Illuminate\Http\Request;
use Inertia\Response;

class ActivityController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $activeAuditFilters = $request->validate([
            'auditable_type' => ['nullable', 'string'],
            'audit_event' => ['nullable', 'string'],
        ]);

        $sortableColumns = ['createdAt' => 'created_at'];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $query = Audit::query()
            ->with(['auditable', 'user'])
            ->when($activeAuditFilters['auditable_type'] ?? null, fn ($query, $type) => $query->where('auditable_type', $type))
            ->when($activeAuditFilters['audit_event'] ?? null, fn ($query, $event) => $query->where('event', $event));

        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

        $audits = $query->paginate(100, pageName: 'audit_page')
            ->withQueryString()
            ->through(fn (Audit $audit): array => AdminAuditListEntryData::fromModel($audit)->toArray());

        $allAuditableTypes = Audit::query()
            ->select('auditable_type')
            ->distinct()
            ->orderBy('auditable_type')
            ->pluck('auditable_type')
            ->map(fn (string $type): AdminAuditTypeData => new AdminAuditTypeData(
                value: $type,
                label: class_basename($type),
            ))
            ->values()
            ->all();

        $allAuditEvents = Audit::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event')
            ->all();

        return $this->inertiaRender('Activity/AuditList', new AdminAuditListPageData(
            ...$sortState,
            audits: $audits->toArray(),
            auditableTypes: $allAuditableTypes,
            auditEvents: $allAuditEvents,
            filters: [
                'auditable_type' => $activeAuditFilters['auditable_type'] ?? '',
                'audit_event' => $activeAuditFilters['audit_event'] ?? '',
            ],
            indexUrl: route(RoutesWebAdmin::AUDITING_INDEX),
        ));
    }

    public function show(Request $request, Audit $audit): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $audit->load(['auditable', 'user']);

        return $this->inertiaRender('Activity/AuditShow', new AdminAuditPageData(
            audit: AdminAuditDetailData::fromModel($audit),
            indexUrl: route(RoutesWebAdmin::AUDITING_INDEX),
        ));
    }
}
