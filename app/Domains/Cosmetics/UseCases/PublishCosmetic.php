<?php

namespace App\Domains\Cosmetics\UseCases;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Cosmetics\Exceptions\InvalidCosmeticException;
use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Models\Cosmetic;
use App\Models\CosmeticRevision;
use Illuminate\Support\Facades\DB;

final class PublishCosmetic
{
    /**
     * Shows the draft of the cosmetic to players. Does nothing if there is no draft.
     *
     * @throws InvalidCosmeticException If the limits changed after the draft was saved
     */
    public function execute(Cosmetic $cosmetic): CosmeticRevision
    {
        return DB::transaction(function () use ($cosmetic): CosmeticRevision {
            Cosmetic::whereKey($cosmetic->id)->lockForUpdate()->sole();

            $revision = $cosmetic->latestRevision()->firstOrFail();
            if ($revision->published_at !== null) {
                return $revision;
            }

            CosmeticSlot::fromCosmeticId($cosmetic->key)->validate($revision->settings);
            $revision->update(['published_at' => now()]);
            DB::afterCommit(fn () => CosmeticsUpdated::dispatch());

            return $revision;
        });
    }
}
