<?php

namespace App\Domains\Perks\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\Perks\Jobs\SyncPerkHoldersJob;
use App\Models\Cosmetic;
use App\Models\Perk;
use Illuminate\Support\Facades\DB;

final class SavePerk
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * Saves the perk, and the permission nodes and cosmetics it grants. Accounts that already have the perk get the changes too.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $nodes
     * @param  list<int>  $cosmeticIds
     */
    public function execute(Perk $perk, array $attributes, array $nodes, array $cosmeticIds): Perk
    {
        return DB::transaction(function () use ($perk, $attributes, $nodes, $cosmeticIds): Perk {
            $perk->fill($attributes);
            $areHomesChanged = $perk->exists && $perk->isDirty('additional_homes');
            $perk->save();

            $areNodesChanged = $this->replaceNodes($perk, $nodes);
            $areCosmeticsChanged = $this->replaceCosmetics($perk, $cosmeticIds);

            if (! $perk->wasRecentlyCreated && ($areHomesChanged || $areNodesChanged || $areCosmeticsChanged)) {
                SyncPerkHoldersJob::dispatch($perk->id)->afterCommit();
            }

            return $perk;
        });
    }

    /**
     * @param  list<string>  $nodes
     */
    private function replaceNodes(Perk $perk, array $nodes): bool
    {
        $current = $perk->permissions()->orderBy('node')->pluck('node')->all();
        $removed = array_values(array_diff($current, $nodes));
        $added = array_values(array_diff($nodes, $current));

        if ($removed === [] && $added === []) {
            return false;
        }

        $perk->permissions()->whereIn('node', $removed)->delete();
        // Saved as models, because that is what enforces the allowlist
        $perk->permissions()->createMany(array_map(fn (string $node): array => ['node' => $node], $added));

        $this->auditEventRecorder->record(
            subject: $perk,
            event: 'sync',
            oldValues: ['permission_nodes' => $removed],
            newValues: ['permission_nodes' => $added],
        );

        return true;
    }

    /**
     * @param  list<int>  $cosmeticIds
     */
    private function replaceCosmetics(Perk $perk, array $cosmeticIds): bool
    {
        ['attached' => $added, 'detached' => $removed] = $perk->cosmetics()->sync($cosmeticIds);

        if ($removed === [] && $added === []) {
            return false;
        }

        $keysById = Cosmetic::whereKey([...$removed, ...$added])->orderBy('key')->pluck('key', 'id');
        $this->auditEventRecorder->record(
            subject: $perk,
            event: 'sync',
            oldValues: ['cosmetics' => $keysById->only($removed)->values()->all()],
            newValues: ['cosmetics' => $keysById->only($added)->values()->all()],
        );

        return true;
    }
}
