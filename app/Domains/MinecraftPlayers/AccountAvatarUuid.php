<?php

namespace App\Domains\MinecraftPlayers;

use App\Models\Account;
use Illuminate\Support\Facades\Cache;

/**
 * The avatar shown for an account is the UUID of one of its linked players.
 *
 * Cached so that every admin page load does not query for it. Entries are
 * forgotten by AccountAvatarUuidObserver whenever a linked player changes.
 */
final class AccountAvatarUuid
{
    public const CACHE_TTL_SECONDS = 300;
    private const KEY_PREFIX = 'admin:account-avatar-uuid:';

    public function forAccount(Account $account): ?string
    {
        // Stored inside an array because a bare null would not be cached by Cache::remember.
        $cached = Cache::remember(
            self::KEY_PREFIX.$account->id,
            self::CACHE_TTL_SECONDS,
            fn (): array => ['uuid' => $account->minecraftAccount()->value('uuid')],
        );

        return $cached['uuid'];
    }

    public function forget(?int $accountId): void
    {
        if ($accountId !== null) {
            Cache::forget(self::KEY_PREFIX.$accountId);
        }
    }
}
