<?php

namespace App\Domains\Entitlements;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Entitlements\Listeners\SyncChangedEntitlements;
use App\Domains\Perks\Events\AccountPerksChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class EntitlementsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(
            EntitlementsChanged::class,
            SyncChangedEntitlements::class,
        );

        Event::listen(fn (AccountPerksChanged $event) => EntitlementsChanged::dispatch($event->accountId));
    }
}
