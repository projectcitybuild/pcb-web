<?php

namespace App\Domains\Permissions;

use App\Http\Data\AdminSharedPagePropsData;
use App\Models\Account;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

class PermissionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PermissionsRepository::class);
        $this->app->terminating(fn () => $this->app->forgetScopedInstances());
    }

    public function boot(): void
    {
        $this->registerPermissionGate();
        $this->registerInertiaProps();
    }

    private function registerPermissionGate(): void
    {
        Gate::define(
            ability: 'permission',
            callback: fn ($account, $permissionName) => app(PermissionsRepository::class)->hasPermission(
                $permissionName,
                $account,
            ),
        );
        Gate::define('access-manage', fn () => Gate::allows('permission', 'web.manage.*'));
        Gate::define('access-review', fn () => Gate::allows('permission', 'web.review.*'));
        Gate::define('access-audit', fn (Account $account): bool => $account->isAdmin());
    }

    private function registerInertiaProps(): void
    {
        Inertia::share([
            'is_admin' => function () {
                $account = Auth::user();
                if (! $account) {
                    return AdminSharedPagePropsData::serializeProp('is_admin', false);
                }
                return AdminSharedPagePropsData::serializeProp('is_admin', $account->isAdmin());
            },
            'permissions' => function () {
                $account = Auth::user();
                if (! $account) {
                    return AdminSharedPagePropsData::serializeProp('permissions', null);
                }
                return AdminSharedPagePropsData::serializeProp(
                    'permissions',
                    app(PermissionsRepository::class)->getPermissionNames($account),
                );
            },
        ]);
    }
}
