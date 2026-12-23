<?php

namespace App\Domains\Entitlements\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Something that contributes to the account's entitlements was added, changed or removed.
 */
final class EntitlementsChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $accountId,
    ) {}
}
