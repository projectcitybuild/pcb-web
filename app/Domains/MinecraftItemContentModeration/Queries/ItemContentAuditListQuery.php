<?php

namespace App\Domains\MinecraftItemContentModeration\Queries;

use App\Core\Utilities\LikePattern;
use App\Models\ItemContentAudit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ItemContentAuditListQuery
{
    /**
     * Audits whose content is still retained, newest first.
     *
     * @param  array{player: string, from: string, to: string, content_type: string, moderation_status: string, category: string, severity: string, content: string}  $filters  Empty strings disable a filter.
     * @return LengthAwarePaginator<int, ItemContentAudit>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return ItemContentAudit::query()
            ->join('minecraft_item_content_versions as versions', 'versions.id', '=', 'minecraft_item_content_audits.content_version_id')
            ->select('minecraft_item_content_audits.*')
            ->whereNotNull('versions.content')
            ->when($filters['player'] !== '', function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->where('minecraft_item_content_audits.player_uuid', $filters['player'])
                        ->orWhere('minecraft_item_content_audits.player_name', 'like', LikePattern::contains($filters['player']));
                });
            })
            ->when($filters['from'] !== '', fn (Builder $query) => $query->where(
                'minecraft_item_content_audits.occurred_at',
                '>=',
                CarbonImmutable::parse($filters['from'])->startOfDay(),
            ))
            ->when($filters['to'] !== '', fn (Builder $query) => $query->where(
                'minecraft_item_content_audits.occurred_at',
                '<=',
                CarbonImmutable::parse($filters['to'])->endOfDay(),
            ))
            ->when($filters['content_type'] !== '', fn (Builder $query) => $query->where(
                'minecraft_item_content_audits.object_type',
                $filters['content_type'],
            ))
            ->when($filters['moderation_status'] !== '', fn (Builder $query) => $query->where(
                'minecraft_item_content_audits.moderation_status',
                $filters['moderation_status'],
            ))
            ->when($filters['severity'] !== '', fn (Builder $query) => $query->where(
                'versions.severity',
                $filters['severity'],
            ))
            // JSON_SEARCH reads the decoded value, because stored findings escape "/" and a text match would miss it.
            // Its pattern treats % and _ as wildcards, so they are escaped with "!".
            ->when($filters['category'] !== '', fn (Builder $query) => $query->whereRaw(
                "JSON_SEARCH(versions.findings, 'one', ?, '!', '$[*].category') IS NOT NULL",
                [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['category'])],
            ))
            ->when($filters['content'] !== '', function (Builder $query) use ($filters): void {
                $query->where(function (Builder $query) use ($filters): void {
                    $query->where('versions.content', 'like', LikePattern::contains($filters['content']))
                        ->orWhereRaw('CAST(versions.content_fields AS CHAR) LIKE ?', [LikePattern::contains($filters['content'])]);
                });
            })
            ->with('contentVersion')
            ->orderByDesc('minecraft_item_content_audits.occurred_at')
            ->orderByDesc('minecraft_item_content_audits.id')
            ->paginate(30);
    }
}
