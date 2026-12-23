<?php

namespace App\Domains\MinecraftPlayers;

use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Forgets the cached avatar for the account(s) a player belongs to whenever the
 * avatar could have changed: a player is added, removed, re-linked, or re-keyed.
 */
final class AccountAvatarUuidObserver
{
    public function __construct(private readonly AccountAvatarUuid $avatars) {}

    public function saved(Model $model): void
    {
        if (! $model instanceof MinecraftPlayer) {
            return;
        }

        if ($model->wasRecentlyCreated || $model->wasChanged(['account_id', 'uuid'])) {
            $previousAccountId = $model->wasChanged('account_id')
                ? $model->getOriginal('account_id')
                : $model->account_id;

            $this->forgetAfterCommit($previousAccountId, $model->account_id);
        }
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof MinecraftPlayer) {
            $this->forgetAfterCommit($model->account_id, $model->account_id);
        }
    }

    /**
     * Waits for the commit so a concurrent request cannot re-cache the old avatar in between.
     */
    private function forgetAfterCommit(?int $previousAccountId, ?int $currentAccountId): void
    {
        DB::afterCommit(function () use ($previousAccountId, $currentAccountId): void {
            $this->avatars->forget($previousAccountId);
            $this->avatars->forget($currentAccountId);
        });
    }
}
