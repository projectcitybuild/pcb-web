<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Audit;
use App\Models\Badge;
use App\Models\BanAppeal;
use App\Models\DiscordRoleMapping;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use App\Models\Role;
use App\Models\Server;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config([
        'audit.console' => true,
        'inertia.ssr.enabled' => false,
    ]);
});

it('lists only audit records matching the subject type and event filters', function () {
    $this->actingAs($this->adminAccount());
    $server = Server::factory()->create(['name' => 'Audited Server']);
    $audit = $server->audits()->where('event', 'created')->firstOrFail();
    $server->update(['name' => 'Renamed Server']);
    Badge::factory()->create();

    $this->get(route(RoutesWebAdmin::AUDITING_INDEX, [
        'auditable_type' => $audit->auditable_type,
        'audit_event' => 'created',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Activity/AuditList')
            ->where('filters.auditable_type', $audit->auditable_type)
            ->where('filters.audit_event', 'created')
            ->has('audits.data', 1)
            ->where('audits.data.0.id', $audit->id)
            ->where('audits.data.0.action', 'Server created')
            ->where('audits.data.0.subject', 'Server #'.$server->id)
            ->where('audits.data.0.showUrl', route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        );
});

it('renders player operator elevations with duration details', function () {
    $this->actingAs($this->adminAccount());
    $this->travelTo('2026-07-14 12:00:00');

    $activePlayer = MinecraftPlayer::factory()->create(['alias' => 'Active Player']);
    $endedPlayer = MinecraftPlayer::factory()->create(['alias' => 'Ended Player']);

    PlayerOpElevation::create([
        'player_id' => $endedPlayer->id,
        'reason' => 'Finished maintenance',
        'started_at' => now()->subDay(),
        'ended_at' => now()->subHours(20),
    ]);

    PlayerOpElevation::create([
        'player_id' => $activePlayer->id,
        'reason' => 'Current maintenance',
        'started_at' => now()->subHour(),
        'ended_at' => now()->addHour(),
    ]);

    $this->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OpElevations/OpElevationList')
            ->where('elevations.data.0.player.alias', 'Active Player')
            ->where('elevations.data.0.player.id', $activePlayer->id)
            ->where('elevations.data.0.reason', 'Current maintenance')
            ->where('elevations.data.0.startedAt', '2026-07-14T11:00:00+00:00')
            ->where('elevations.data.0.endedAt', '2026-07-14T13:00:00+00:00')
            ->where('elevations.data.0.isActive', true)
            ->where('elevations.data.1.player.alias', 'Ended Player')
            ->where('elevations.data.1.player.id', $endedPlayer->id)
            ->where('elevations.data.1.reason', 'Finished maintenance')
            ->where('elevations.data.1.isActive', false)
        );
});

it('shows audit changes to administrators', function () {
    $this->actingAs($this->adminAccount());
    $server = Server::factory()->create(['name' => 'Audited Server']);
    $audit = $server->audits()->where('event', 'created')->firstOrFail();

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Activity/AuditShow')
            ->where('audit.id', $audit->id)
            ->where('audit.event', 'created')
            ->where('audit.subject.text', 'Audited Server')
            ->where('audit.changes', fn ($changes) => collect($changes)->contains(fn ($change) => $change['attribute'] === 'name'
                && $change['newValue']['text'] === 'Audited Server'))
        );
});

it('renders array audit entries to administrators', function () {
    $this->actingAs($this->adminAccount());
    $account = Account::factory()->create();
    $audit = Audit::create([
        'event' => 'updated',
        'auditable_type' => 'account',
        'auditable_id' => $account->id,
        'old_values' => ['role_names' => ['member', 'builder']],
        'new_values' => ['role_names' => ['member', 'admin']],
    ]);

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Activity/AuditShow')
            ->where('audit.changes.0.oldEntries', [
                ['state' => 'kept', 'text' => 'member'],
                ['state' => 'removed', 'text' => 'builder'],
            ])
            ->where('audit.changes.0.newEntries', [
                ['state' => 'kept', 'text' => 'member'],
                ['state' => 'added', 'text' => 'admin'],
            ])
        );
});

it('forbids non-admins from accessing the auditing area', function () {
    $audit = Audit::create([
        'event' => 'created',
        'auditable_type' => Server::class,
        'auditable_id' => 999,
        'old_values' => [],
        'new_values' => [],
    ]);

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebAdmin::AUDITING_INDEX))
        ->assertForbidden();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertForbidden();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_INDEX))
        ->assertForbidden();
});

it('includes recent audit records in the management overview', function () {
    $this->travelTo('2026-01-01 12:00:00');

    $account = $this->adminAccount();
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    $this->actingAs($account);
    $server = Server::factory()->create(['name' => 'Recent Audited Server']);
    $audit = $server->audits()->where('event', 'created')->firstOrFail();

    $this->get(route(RoutesWebAdmin::MANAGE_INDEX))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('recentActivities.0', [
                'id' => 'audit-'.$audit->id,
                'actor' => $account->username,
                'avatarUuid' => $player->uuid,
                'action' => 'Server created',
                'event' => 'created',
                'subject' => 'Server #'.$server->id,
                'createdAt' => $audit->created_at->toIso8601String(),
            ])
            ->where('activityUrl', route(RoutesWebAdmin::AUDITING_INDEX))
        );
});

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebAdmin::AUDITING_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('forbids staff holding every manage permission from the auditing area', function () {
    $this->actingAs($this->createStaffAccountWithPermissions(
        array_map(fn (WebManagePermission $permission): string => $permission->value, WebManagePermission::cases()),
    ))
        ->get(route(RoutesWebAdmin::AUDITING_INDEX))
        ->assertForbidden();
});

it('attributes audits without an actor to the system and keeps subjects that no longer exist', function () {
    $this->actingAs($this->adminAccount());
    $audit = Audit::create([
        'event' => 'deleted',
        'auditable_type' => 'server',
        'auditable_id' => 999,
        'old_values' => ['name' => 'Gone Server'],
        'new_values' => [],
    ]);

    $this->get(route(RoutesWebAdmin::AUDITING_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('audits.data.0.id', $audit->id)
            ->where('audits.data.0.actor', 'System')
            ->where('audits.data.0.subject', 'Server #999')
            ->where('audits.data.0.action', 'Server deleted')
        );

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('audit.actor', 'System')
            ->where('audit.subject', ['text' => 'Server #999', 'href' => null, 'kind' => 'value'])
            ->where('audit.changes.0', [
                'attribute' => 'name',
                'description' => 'Removed',
                'oldValue' => ['text' => 'Gone Server', 'href' => null, 'kind' => 'value'],
                'newValue' => ['text' => 'Unset', 'href' => null, 'kind' => 'unset'],
                'oldEntries' => null,
                'newEntries' => null,
            ])
        );
});

it('describes each changed attribute according to the audit event', function (string $event, string $description) {
    $this->actingAs($this->adminAccount());
    $server = Server::factory()->create();
    $audit = Audit::create([
        'event' => $event,
        'auditable_type' => 'server',
        'auditable_id' => $server->id,
        'old_values' => ['name' => 'Before'],
        'new_values' => ['name' => 'After'],
    ]);

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('audit.changes.0.description', $description));
})->with([
    'created' => ['created', 'Set'],
    'deleted' => ['deleted', 'Removed'],
    'restored' => ['restored', 'Restored'],
    'updated' => ['updated', 'Updated'],
    'custom event' => ['sync', 'Updated'],
]);

it('formats boolean, null, structured and related values for display', function () {
    $this->actingAs($this->adminAccount());
    $owner = Account::factory()->create(['username' => 'previous-owner']);
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);
    $role = Role::factory()->create();
    $roleAudit = Audit::create([
        'event' => 'updated',
        'auditable_type' => 'role',
        'auditable_id' => $role->id,
        'old_values' => ['is_admin' => false, 'alias' => null, 'name' => ['nested' => 'value']],
        'new_values' => ['is_admin' => true, 'alias' => 'Mod', 'name' => 'Moderator'],
    ]);
    $playerAudit = Audit::create([
        'event' => 'updated',
        'auditable_type' => 'minecraft_player',
        'auditable_id' => $player->id,
        'old_values' => ['account_id' => $owner->id],
        'new_values' => ['account_id' => null],
    ]);

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $roleAudit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('audit.changes.0.attribute', 'alias')
            ->where('audit.changes.0.oldValue', ['text' => 'Null', 'href' => null, 'kind' => 'null'])
            ->where('audit.changes.1.attribute', 'is_admin')
            ->where('audit.changes.1.oldValue', ['text' => 'False', 'href' => null, 'kind' => 'boolean'])
            ->where('audit.changes.1.newValue', ['text' => 'True', 'href' => null, 'kind' => 'boolean'])
            ->where('audit.changes.2.attribute', 'name')
            ->where('audit.changes.2.oldValue.text', "{\n    \"nested\": \"value\"\n}")
        );

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $playerAudit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('audit.changes.0.oldValue', [
                'text' => 'previous-owner',
                'href' => route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $owner),
                'kind' => 'link',
            ])
            ->where('audit.changes.0.newValue', ['text' => 'Null', 'href' => null, 'kind' => 'null'])
        );
});

it('links an audit to its subject in the management area', function (Closure $createSubject, Closure $expectedText, Closure $expectedHref) {
    $this->actingAs($this->adminAccount());
    $subject = $createSubject();
    $audit = $subject->audits()->where('event', 'created')->firstOrFail();

    $this->get(route(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW, $audit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('audit.subject', [
            'text' => $expectedText($subject),
            'href' => $expectedHref($subject),
            'kind' => 'link',
        ]));
})->with([
    'role' => [
        fn () => Role::factory()->create(['name' => 'moderator']),
        fn () => 'Role moderator',
        fn (Role $role) => route(RoutesWebAdmin::MANAGE_ROLES_INDEX).'#role-'.$role->id,
    ],
    'badge' => [
        fn () => Badge::factory()->create(['display_name' => 'Veteran']),
        fn () => 'Badge Veteran',
        fn (Badge $badge) => route(RoutesWebAdmin::MANAGE_BADGES_EDIT, $badge),
    ],
    'ban appeal' => [
        fn () => BanAppeal::factory()->create(),
        fn (BanAppeal $banAppeal) => "Ban Appeal {$banAppeal->id}",
        fn (BanAppeal $banAppeal) => route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal),
    ],
    'discord role mapping' => [
        fn () => DiscordRoleMapping::factory()->for(Role::factory()->create(['name' => 'architect']))->create(),
        fn () => 'architect',
        fn () => route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX),
    ],
    'server' => [
        fn () => Server::factory()->create(['name' => 'Survival']),
        fn () => 'Survival',
        fn (Server $server) => route(RoutesWebAdmin::MANAGE_SERVERS_EDIT, $server),
    ],
    'player with an alias' => [
        fn () => MinecraftPlayer::factory()->create(['alias' => 'Builder']),
        fn () => 'Builder',
        fn (MinecraftPlayer $player) => route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player),
    ],
    'player without an alias' => [
        fn () => tap(
            MinecraftPlayer::factory()->create(['uuid' => '0123456789abcdef0123456789abcdef']),
            fn (MinecraftPlayer $player) => $player->forceFill(['alias' => null])->saveQuietly(),
        ),
        fn () => '0123456789...',
        fn (MinecraftPlayer $player) => route(RoutesWebAdmin::MANAGE_PLAYERS_SHOW, $player),
    ],
]);
