<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['audit.console' => true]);
});

dataset('roles with staff powers', [
    'admin role' => [fn () => Role::factory()->administrator()->create()],
    'staff role without permissions' => [fn () => Role::factory()->staff()->create(['name' => 'helper'])],
    'other role with a permission' => [function () {
        $role = Role::factory()->architect()->create();
        $role->permissions()->create(['permission' => WebManagePermission::BADGES_VIEW->value]);

        return $role;
    }],
]);

it('revokes permissions on the next request when an account loses a role', function () {
    config(['inertia.ssr.enabled' => false]);

    $actor = $this->adminAccount();
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertOk();

    $this->actingAs($actor)
        ->put('/manage/accounts/'.$staff->id.'/roles', [
            'account_role_ids' => [],
        ])
        ->assertRedirect();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
        ->assertForbidden();
});

it('audits account role changes through the manage endpoint', function () {
    $actor = $this->adminAccount();
    $account = Account::factory()->create();
    $role = Role::factory()->create(['name' => 'audited-role']);

    $this->actingAs($actor)
        ->put('/manage/accounts/'.$account->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $audit = $account->audits()->where('event', 'sync')->firstOrFail();

    expect($account->roles()->whereKey($role->id)->exists())->toBeTrue();
    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->new_values)->toBe(['role_names' => ['audited-role']]);
});

it('forbids updating roles without the roles assign permission', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $role = Role::factory()->create();

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$editor->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertForbidden();

    expect($editor->roles()->whereKey($role->id)->exists())->toBeFalse();
});

it('prevents a non-admin from granting a role with staff powers', function (Closure $createRole) {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $account = Account::factory()->create();
    $harmlessRole = Role::factory()->create();
    $staffRole = $createRole();

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$account->id.'/roles', [
            'account_role_ids' => [$harmlessRole->id, $staffRole->id],
        ])
        ->assertForbidden();

    expect($account->roles()->count())->toBe(0);
})->with('roles with staff powers');

it('prevents a non-admin from changing the roles of a staff member', function (string $staffAccount) {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $staff = $staffAccount === 'self' ? $editor : $this->{$staffAccount}();
    $originalRoleIds = $staff->roles()->pluck('roles.id')->all();

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$staff->id.'/roles', [
            'account_role_ids' => [],
        ])
        ->assertForbidden();

    expect($originalRoleIds)->not->toBeEmpty()
        ->and($staff->roles()->pluck('roles.id')->all())->toBe($originalRoleIds);
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount', 'themselves' => 'self']);

it('allows a non-admin role assigner to grant non-admin roles', function () {
    $editor = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ROLES_ASSIGN->value,
    ]);
    $account = Account::factory()->create();
    $role = Role::factory()->create(['is_admin' => false]);

    $this->actingAs($editor)
        ->put('/manage/accounts/'.$account->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    expect($account->roles()->whereKey($role->id)->exists())->toBeTrue();
});

it('lists assignable roles without default and staff roles and with the account roles selected', function (Closure $createRole) {
    config(['inertia.ssr.enabled' => false]);
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_ASSIGN->value]);
    $account = Account::factory()->create();
    Role::factory()->member()->create();
    $staffRole = $createRole();
    $assignedRole = Role::factory()->create(['name' => 'assigned-role']);
    $account->roles()->attach($assignedRole);

    $this->actingAs($assigner)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_INDEX, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountRoleSelect')
            ->where('account_id', $account->id)
            ->where('account_role_ids', [$assignedRole->id])
            ->where('roles', fn ($roles) => collect($roles)->pluck('id')->doesntContain($staffRole->id)
                && collect($roles)->pluck('name')->doesntContain('member')
                && collect($roles)->pluck('id')->contains($assignedRole->id))
        );
})->with('roles with staff powers');

it('lists admin roles as assignable to administrators', function () {
    config(['inertia.ssr.enabled' => false]);
    $admin = $this->adminAccount();
    $account = Account::factory()->create();
    $adminRole = $admin->roles()->firstOrFail();

    $this->actingAs($admin)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_INDEX, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('roles', fn ($roles) => collect($roles)->pluck('id')->contains($adminRole->id))
        );
});

it('forbids listing assignable roles without the roles assign permission', function () {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create();

    $this->actingAs($editor)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_INDEX, $account))
        ->assertForbidden();
});

it('forbids updating roles without the account edit permission', function () {
    $assigner = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_ASSIGN->value]);
    $account = Account::factory()->create();
    $role = Role::factory()->create();

    $this->actingAs($assigner)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_UPDATE, $account), [
            'account_role_ids' => [$role->id],
        ])
        ->assertForbidden();

    expect($account->roles()->count())->toBe(0);
});

it('rejects assigning a role that does not exist', function () {
    $admin = $this->adminAccount();
    $account = Account::factory()->create();

    $this->actingAs($admin)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_UPDATE, $account), [
            'account_role_ids' => [999999],
        ])
        ->assertSessionHasErrors(['account_role_ids.0' => 'The selected account_role_ids.0 is invalid.']);

    expect($account->roles()->count())->toBe(0);
});

it('queues a Discord role sync for the account after its roles change', function () {
    Bus::fake([SyncDiscordRoleJob::class]);
    $admin = $this->adminAccount();
    $account = Account::factory()->create();
    $discordAccount = ExternalAccount::factory()->create(['account_id' => $account->id]);
    $role = Role::factory()->create();

    $this->actingAs($admin)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_ROLES_UPDATE, $account), [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Roles updated successfully.');

    Bus::assertDispatched(
        SyncDiscordRoleJob::class,
        fn (SyncDiscordRoleJob $job) => $job->discordUserId === $discordAccount->provider_user_id,
    );
});

it('announces changed entitlements after the account roles change', function () {
    $actor = $this->adminAccount();
    $account = Account::factory()->create();
    $role = Role::factory()->create();
    Event::fake([EntitlementsChanged::class]);

    $this->actingAs($actor)
        ->put('/manage/accounts/'.$account->id.'/roles', [
            'account_role_ids' => [$role->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    Event::assertDispatched(
        EntitlementsChanged::class,
        fn (EntitlementsChanged $event): bool => $event->accountId === $account->id,
    );
});
