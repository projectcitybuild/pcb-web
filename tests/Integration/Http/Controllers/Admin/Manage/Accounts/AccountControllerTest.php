<?php

use App\Core\Utilities\Redact;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\AccountActivation;
use App\Models\Badge;
use App\Models\EmailChange;
use App\Models\ExternalAccount;
use App\Models\Milestone;
use App\Models\MinecraftPlayer;
use App\Models\Role;
use App\Models\Trophy;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('filters accounts by whether they have a player', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $accountWithPlayer = Account::factory()->create();
    $accountWithoutPlayer = Account::factory()->create();
    MinecraftPlayer::factory()->create(['account_id' => $manager->id]);
    MinecraftPlayer::factory()->create(['account_id' => $accountWithPlayer->id]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['has_player' => '1']))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['id' => $accountWithPlayer->id]);

    $this->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['has_player' => '0']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $accountWithoutPlayer->id);
});

it('sorts the account list by an allowed column and direction', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $alpha = Account::factory()->create(['username' => 'Sort Alpha']);
    $zulu = Account::factory()->create(['username' => 'Sort Zulu']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'Sort', 'sort' => 'username', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $alpha->id)
        ->assertJsonPath('data.1.id', $zulu->id);

    $this->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'Sort', 'sort' => 'username', 'direction' => 'desc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $zulu->id)
        ->assertJsonPath('data.1.id', $alpha->id);
});

it('preserves filters and sorting in account pagination URLs', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    foreach (range(0, 50) as $index) {
        Account::factory()->create(['username' => sprintf('Paginate %03d', $index)]);
    }

    $query = ['username' => 'Paginate', 'sort' => 'username', 'direction' => 'asc'];
    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, $query))
        ->assertOk()
        ->assertJsonPath('total', 51)
        ->assertJsonPath('next_page_url', route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, [...$query, 'page' => 2]));

    $this->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, [...$query, 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('data.0.username', 'Paginate 050');
});

it('sorts descending when the sort direction is missing or invalid', function (?string $direction) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $zulu = Account::factory()->create([
        'username' => 'Sort Zulu',
        'created_at' => now()->subDay(),
    ]);
    $alpha = Account::factory()->create([
        'username' => 'Sort Alpha',
        'created_at' => now(),
    ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, array_filter(['username' => 'Sort', 'sort' => 'username', 'direction' => $direction])))
        ->assertOk()
        ->assertJsonPath('data.0.id', $zulu->id)
        ->assertJsonPath('data.1.id', $alpha->id);
})->with([
    'invalid direction' => ['sideways'],
    'missing direction' => [null],
]);

it('sorts newest accounts first when the sort column is not sortable', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $older = Account::factory()->create([
        'username' => 'Sort Alpha',
        'created_at' => now()->subDay(),
    ]);
    $newer = Account::factory()->create([
        'username' => 'Sort Zulu',
        'created_at' => now(),
    ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'Sort', 'sort' => 'unknown', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id);
});

it('sorts accounts by email for managers who can view email addresses', function () {
    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_VIEW->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $alpha = Account::factory()->create([
        'username' => 'Sort Earlier',
        'email' => 'alpha@example.test',
        'created_at' => now()->subDay(),
    ]);
    $zulu = Account::factory()->create([
        'username' => 'Sort Latest',
        'email' => 'zulu@example.test',
        'created_at' => now(),
    ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'Sort', 'sort' => 'email', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $alpha->id)
        ->assertJsonPath('data.0.email', 'alpha@example.test')
        ->assertJsonPath('data.1.id', $zulu->id);
});

it('filters accounts by activation state and redacts listed emails without email permission', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $unactivated = Account::factory()->unactivated()->create(['email' => 'pending@example.test']);
    Account::factory()->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['activated' => '0']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.id', $unactivated->id)
        ->assertJsonPath('data.0.email', Redact::email('pending@example.test'));
});

it('renders the account list page with the requested sort state', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['sort' => 'username', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountList')
            ->where('sort', 'username')
            ->where('direction', 'asc')
            ->missing('accounts')
        );
});

it('forbids listing accounts without the account view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX))
        ->assertForbidden();
});

it('does not sort accounts by redacted email addresses', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $latest = Account::factory()->create([
        'username' => 'Sort Latest',
        'email' => 'zulu@example.test',
        'created_at' => now(),
    ]);
    Account::factory()->create([
        'username' => 'Sort Earlier',
        'email' => 'alpha@example.test',
        'created_at' => now()->subDay(),
    ]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'Sort', 'sort' => 'email', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $latest->id);
});

it('redacts account email for managers without email permission', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create(['email' => 'private@example.com']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.email', Redact::email($account->email))
            ->where('account.username', $account->username)
            ->missing('account.name')
            ->where('is_admin', false)
            ->where('permissions', [WebManagePermission::ACCOUNTS_VIEW->value])
            ->where('pending_appeals', 0)
            ->where('pending_build_rank_apps', 0)
            ->where('success', null)
        );
});

it('shows account email to managers with email permission', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_VIEW->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $account = Account::factory()->create(['email' => 'private@example.com']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.email', 'private@example.com')
            ->where('permissions', [
                WebManagePermission::ACCOUNTS_VIEW->value,
                WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
            ])
        );
});

it('shows a linked Discord account in account details', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $discordAccount = ExternalAccount::factory()->create([
        'account_id' => $account->id,
        'provider_user_id' => '123456789012345678',
        'username' => 'builder',
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.discord_account.provider_user_id', $discordAccount->provider_user_id)
            ->where('account.discord_account.username', $discordAccount->username)
        );
});

it('serializes loaded account relations as typed objects', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $role = Role::factory()->staff()->create();
    $account->roles()->attach($role->id);
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.roles.0.id', $role->id)
            ->where('account.roles.0.name', $role->name)
            ->where('account.minecraft_account.0.id', $player->id)
            ->where('account.minecraft_account.0.uuid', $player->uuid)
        );
});

it('renders account edit data through the account DTO', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $account = Account::factory()->create(['email' => 'edit@example.com']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EDIT, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountEdit')
            ->where('account.id', $account->id)
            ->where('account.email', 'edit@example.com')
            ->where('account.username', $account->username)
        );
});

it('updates an account creation date without changing a blank password', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['password' => 'existing-password-hash']);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
            'email' => $account->email,
            'username' => $account->username,
            'password' => null,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $updatedAccount = $account->fresh();

    expect($updatedAccount->created_at->format('Y-m-d H:i:s'))->toBe('2025-01-02 03:04:05');
    expect($updatedAccount->password)->toBe('existing-password-hash');
});

it('creates an account with the submitted creation date', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);

    $response = $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_STORE), [
            'email' => 'created@example.test',
            'username' => 'created-account',
            'password' => 'Safe-Passphrase-309!',
            'created_at' => '2025-01-02T03:04:05.000Z',
        ]);

    $account = Account::where('email', 'created@example.test')->firstOrFail();

    $response->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));
    expect($account->created_at->format('Y-m-d H:i:s'))->toBe('2025-01-02 03:04:05');
});

it('serializes badges and activations on the account page', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    $badge = Badge::factory()->create();
    $account->badges()->attach($badge);
    $activation = AccountActivation::factory()->create([
        'account_id' => $account->id,
        'expires_at' => '2026-12-22 10:00:00',
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.badges.0.id', $badge->id)
            ->where('account.badges.0.pivot', [
                'account_id' => $account->id,
                'badge_id' => $badge->id,
            ])
            ->where('account.activations.0.id', $activation->id)
            ->where('account.activations.0.expires_at', '2026-12-22T10:00:00.000000Z')
        );
});

it('shows pending email changes to managers with email permission', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_VIEW->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $account = Account::factory()->create();
    $emailChange = EmailChange::factory()->create([
        'account_id' => $account->id,
        'email' => 'pending@example.test',
        'expires_at' => '2026-12-23 10:00:00',
    ]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->where('account.email_change_requests.0.id', $emailChange->id)
            ->where('account.email_change_requests.0.email', 'pending@example.test')
            ->where('account.email_change_requests.0.expires_at', '2026-12-23T10:00:00.000000Z')
            ->missing('account.email_change_requests.0.token')
        );
});

it('hides pending email changes from managers without email permission', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create();
    EmailChange::factory()->create(['account_id' => $account->id]);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Accounts/AccountShow')
            ->missing('account.email_change_requests')
        );
});

it('renders the account creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);

    $this->actingAs($manager)
        ->get(route('manage.accounts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Accounts/AccountCreate'));
});

it('forbids the account creation form without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);

    $this->actingAs($viewer)
        ->get(route('manage.accounts.create'))
        ->assertForbidden();
});

it('rejects creating an account with an email that is already registered', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    Account::factory()->create(['email' => 'taken@example.test']);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_STORE), [
            'email' => 'taken@example.test',
            'username' => 'new-account',
            'password' => 'Safe-Passphrase-309!',
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertSessionHasErrors(['email' => 'The email has already been taken.']);

    expect(Account::where('username', 'new-account')->exists())->toBeFalse();
});

it('requires a password when creating an account', function (?string $password) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_STORE), [
            'email' => 'new@example.test',
            'username' => 'new-account',
            'password' => $password,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertSessionHasErrors(['password' => 'The password field is required.']);

    expect(Account::where('username', 'new-account')->exists())->toBeFalse();
})->with(['missing' => null, 'empty' => '']);

it('forbids creating an account without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_STORE), [
            'email' => 'created@example.test',
            'username' => 'created-account',
            'password' => 'Safe-Passphrase-309!',
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertForbidden();

    expect(Account::where('email', 'created@example.test')->exists())->toBeFalse();
});

it('hashes a new password when updating an account', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['password' => 'existing-password-hash']);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
            'email' => 'renamed@example.test',
            'username' => $account->username,
            'password' => 'Another-Passphrase-417!',
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Account updated successfully.');

    $account->refresh();
    expect($account->email)->toBe('renamed@example.test')
        ->and(Hash::check('Another-Passphrase-417!', $account->password))->toBeTrue();
});

it('forbids updating an account without the account edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create(['email' => 'original@example.test']);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
            'email' => 'changed@example.test',
            'username' => $account->username,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertForbidden();

    expect($account->fresh()->email)->toBe('original@example.test');
});

it('forbids a non-admin from changing the account of a staff member', function (string $staffAccount) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->{$staffAccount}();
    $originalEmail = $staff->email;

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $staff), [
            'email' => 'attacker@example.test',
            'username' => $staff->username,
            'password' => 'Another-Passphrase-417!',
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertForbidden();

    expect($staff->refresh()->email)->toBe($originalEmail)
        ->and(Hash::check('Another-Passphrase-417!', $staff->password))->toBeFalse();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);

it('forbids a non-admin from changing an account whose role only grants website permissions', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['email' => 'original@example.test']);
    $role = Role::factory()->member()->create();
    $role->permissions()->create(['permission' => WebManagePermission::BADGES_VIEW->value]);
    $account->roles()->attach($role);

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
            'email' => 'attacker@example.test',
            'username' => $account->username,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertForbidden();

    expect($account->fresh()->email)->toBe('original@example.test');
});

it('lets an administrator change another administrator\'s account', function () {
    $administrator = $this->adminAccount();
    $otherAdministrator = Account::factory()->create();
    $otherAdministrator->roles()->attach($administrator->roles);

    $this->actingAs($administrator)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $otherAdministrator), [
            'email' => 'renamed@example.test',
            'username' => $otherAdministrator->username,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $otherAdministrator));

    expect($otherAdministrator->refresh()->email)->toBe('renamed@example.test');
});

it('hides the email on the edit page and keeps it when left blank without email permission', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['email' => 'private@example.test']);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EDIT, $account))
        ->assertOk()
        ->assertDontSee('private@example.test');
    $this->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
        'email' => '',
        'username' => 'renamed-account',
        'created_at' => '2025-01-02T03:04:05.000Z',
    ])->assertSessionHasNoErrors();

    $updatedAccount = $account->fresh();
    expect($updatedAccount->username)->toBe('renamed-account')
        ->and($updatedAccount->email)->toBe('private@example.test');
});

it('requires the email from managers who can see it', function () {
    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::ACCOUNTS_EDIT->value,
        WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
    ]);
    $account = Account::factory()->create();

    $this->actingAs($manager)
        ->put(route(RoutesWebAdmin::MANAGE_ACCOUNTS_UPDATE, $account), [
            'email' => '',
            'username' => $account->username,
            'created_at' => '2025-01-02T03:04:05.000Z',
        ])
        ->assertSessionHasErrors('email');
});

it('filters accounts by email only for managers with email permission', function (array $permissions, int $matches) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value, ...$permissions]);
    Account::factory()->create(['username' => 'filter-one', 'email' => 'alpha@example.test']);
    Account::factory()->create(['username' => 'filter-two', 'email' => 'zulu@example.test']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_ACCOUNTS_INDEX, ['username' => 'filter-', 'email' => 'alpha']))
        ->assertOk()
        ->assertJsonPath('total', $matches);
})->with([
    'with permission' => [[WebManagePermission::ACCOUNTS_VIEW_EMAIL->value], 1],
    'without permission' => [[], 2],
]);

it('shows trophies and reached milestones only to staff who may view them', function (array $extraPermissions, bool $isVisible) {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value, ...$extraPermissions]);
    $account = Account::factory()->create();
    $trophy = Trophy::factory()->for($account)->create();
    $reached = $account->milestones()->create([
        'milestone_id' => Milestone::factory()->create()->id,
        'reached_at' => now(),
    ]);
    Milestone::factory()->create();

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $isVisible
            ? $page->where('account.trophies.0.id', $trophy->id)
                ->has('account.milestones', 1)
                ->where('account.milestones.0.id', $reached->id)
            : $page->missing('account.trophies')->missing('account.milestones')
        );
})->with([
    'with permission' => [[WebManagePermission::TROPHIES_VIEW->value, WebManagePermission::MILESTONES_VIEW->value], true],
    'without permission' => [[], false],
]);
