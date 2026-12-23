<?php

namespace App\Domains\Entitlements;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Entitlements\Listeners\SyncChangedEntitlements;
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
    }
}
