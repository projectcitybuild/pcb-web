<?php

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\PermissionsRepository;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Models\Account;
use App\Models\Role;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * @param  list<string>  $permissionNames
 */
function permissionGateTestAccount(array $permissionNames, bool $isAdmin = false): Account
{
    $account = Account::factory()->create();
    $role = $isAdmin
        ? Role::factory()->administrator()->create()
        : Role::factory()->staff()->create();
    $role->permissions()->createMany(
        array_map(fn (string $name): array => ['permission' => $name], $permissionNames),
    );
    $account->roles()->attach($role->id);

    return $account;
}

describe('permission gate', function () {
    it('grants an exact permission held through a role', function () {
        $account = permissionGateTestAccount([WebManagePermission::ROLES_VIEW->value]);

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeTrue();
    });

    it('refuses a permission the account does not hold', function () {
        $account = permissionGateTestAccount([WebManagePermission::ROLES_VIEW->value]);

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_EDIT->value))->toBeFalse();
    });

    it('refuses every permission to an account without roles', function () {
        $account = Account::factory()->create();

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeFalse();
    });

    it('grants any permission, even unknown ones, to administrators', function () {
        $account = permissionGateTestAccount([], isAdmin: true);

        expect(Gate::forUser($account)->allows('permission', 'web.manage.does_not_exist'))->toBeTrue();
    });

    it('matches permission names case-insensitively', function () {
        $account = permissionGateTestAccount(['web.manage.roles.view']);

        expect(Gate::forUser($account)->allows('permission', 'WEB.MANAGE.ROLES.VIEW'))->toBeTrue();
    });

    it('treats a wildcard in the requested permission as matching any held permission under it', function () {
        $account = permissionGateTestAccount([WebReviewPermission::PLAYER_REPORTS_VIEW->value]);

        expect(Gate::forUser($account)->allows('permission', 'web.review.*'))->toBeTrue();
        expect(Gate::forUser($account)->allows('permission', 'web.manage.*'))->toBeFalse();
    });

    it('does not expand a wildcard stored on a role into specific permissions', function () {
        $account = permissionGateTestAccount(['web.manage.*']);

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeFalse();
    });

    it('combines permissions from every role on the account', function () {
        $account = permissionGateTestAccount([WebManagePermission::ROLES_VIEW->value]);
        $secondRole = Role::factory()->create();
        $secondRole->permissions()->create(['permission' => WebManagePermission::BADGES_VIEW->value]);
        $account->roles()->attach($secondRole->id);

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeTrue();
        expect(Gate::forUser($account)->allows('permission', WebManagePermission::BADGES_VIEW->value))->toBeTrue();
        expect(app(PermissionsRepository::class)->getPermissionNames($account))
            ->toEqualCanonicalizing([WebManagePermission::ROLES_VIEW->value, WebManagePermission::BADGES_VIEW->value]);
    });

    it('lists a permission held through several roles once', function () {
        $account = permissionGateTestAccount([WebManagePermission::ROLES_VIEW->value]);
        $secondRole = Role::factory()->create();
        $secondRole->permissions()->create(['permission' => WebManagePermission::ROLES_VIEW->value]);
        $account->roles()->attach($secondRole->id);

        expect(app(PermissionsRepository::class)->getPermissionNames($account))
            ->toBe([WebManagePermission::ROLES_VIEW->value]);
    });

    it('reuses the loaded permissions until the request scope ends', function () {
        $account = permissionGateTestAccount([WebManagePermission::ROLES_VIEW->value]);
        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeTrue();

        $account->roles()->detach();

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeTrue();

        app()->forgetScopedInstances();

        expect(Gate::forUser($account)->allows('permission', WebManagePermission::ROLES_VIEW->value))->toBeFalse();
    });
});

describe('area gates', function () {
    it('decides access to each admin area', function (Closure $makeAccount, bool $canManage, bool $canReview, bool $canAudit, bool $canAnalyze) {
        $this->actingAs($makeAccount());

        expect(Gate::allows('access-manage'))->toBe($canManage);
        expect(Gate::allows('access-review'))->toBe($canReview);
        expect(Gate::allows('access-audit'))->toBe($canAudit);
        expect(Gate::allows('access-analyze'))->toBe($canAnalyze);
    })->with([
        'administrator' => [fn () => permissionGateTestAccount([], isAdmin: true), true, true, true, true],
        'holder of a manage permission' => [fn () => permissionGateTestAccount([WebManagePermission::ACCOUNTS_VIEW->value]), true, false, false, false],
        'holder of a review permission' => [fn () => permissionGateTestAccount([WebReviewPermission::BAN_APPEALS_VIEW->value]), false, true, false, false],
        'holder of an analyze permission' => [fn () => permissionGateTestAccount([WebAnalyzePermission::VIEW->value]), false, false, false, true],
        'holder of every manage and review permission' => [fn () => permissionGateTestAccount([
            ...array_map(fn (WebManagePermission $permission): string => $permission->value, WebManagePermission::cases()),
            ...array_map(fn (WebReviewPermission $permission): string => $permission->value, WebReviewPermission::cases()),
        ]), true, true, false, false],
        'staff without permissions' => [fn () => permissionGateTestAccount([]), false, false, false, false],
        'account without roles' => [fn () => Account::factory()->create(), false, false, false, false],
        'holder of an unrelated permission' => [fn () => permissionGateTestAccount(['minecraft.chat']), false, false, false, false],
    ]);

    it('decides area access for the account asked about rather than the signed-in account', function () {
        $this->actingAs(permissionGateTestAccount([], isAdmin: true));
        $reviewer = permissionGateTestAccount([WebReviewPermission::BAN_APPEALS_VIEW->value]);

        expect(Gate::forUser($reviewer)->allows('access-manage'))->toBeFalse();
        expect(Gate::forUser($reviewer)->allows('access-review'))->toBeTrue();
    });

    it('refuses guests every admin area', function () {
        expect(Gate::allows('access-manage'))->toBeFalse();
        expect(Gate::allows('access-review'))->toBeFalse();
        expect(Gate::allows('access-audit'))->toBeFalse();
        expect(Gate::allows('access-analyze'))->toBeFalse();
    });
});

describe('AuthorizesPermissions', function () {
    $authorizer = fn () => new class
    {
        use AuthorizesPermissions;
    };

    it('accepts permission enums and plain permission names', function () use ($authorizer) {
        $this->actingAs(permissionGateTestAccount([
            WebManagePermission::HOMES_EDIT->value,
            WebReviewPermission::STAFF_APPS_VIEW->value,
        ]));

        expect($authorizer()->can(WebManagePermission::HOMES_EDIT))->toBeTrue();
        expect($authorizer()->can(WebReviewPermission::STAFF_APPS_VIEW))->toBeTrue();
        expect($authorizer()->can(WebManagePermission::HOMES_EDIT->value))->toBeTrue();
        expect($authorizer()->can(WebManagePermission::HOMES_VIEW))->toBeFalse();
    });

    it('aborts with forbidden when a required permission is missing', function () use ($authorizer) {
        $this->actingAs(permissionGateTestAccount([WebManagePermission::HOMES_VIEW->value]));

        $authorizer()->requires(WebManagePermission::HOMES_VIEW);

        expect(fn () => $authorizer()->requires(WebManagePermission::HOMES_EDIT))
            ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));
    });

    it('refuses guests', function () use ($authorizer) {
        expect($authorizer()->can(WebManagePermission::HOMES_VIEW))->toBeFalse();
    });
});

describe('shared admin page props', function () {
    it('shares no permissions and no admin flag with guests', function () {
        expect(value(Inertia::getShared('is_admin')))->toBeFalse();
        expect(value(Inertia::getShared('permissions')))->toBeNull();
    });
});
