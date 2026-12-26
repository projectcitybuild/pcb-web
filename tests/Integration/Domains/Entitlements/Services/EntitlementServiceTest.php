<?php

use App\Domains\Entitlements\Data\OwnedCosmetic;
use App\Domains\Entitlements\Data\PermissionGroup;
use App\Domains\Entitlements\Data\PermissionNode;
use App\Domains\Entitlements\Services\EntitlementService;
use App\Models\Account;
use App\Models\Cosmetic;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $attributes
 */
function grantDonationTier(Account $account, Role $tierRole, array $attributes = []): DonationPerk
{
    return DonationPerk::factory()
        ->for($account)
        ->for(Donation::factory()->for($account))
        ->for(DonationTier::factory()->for($tierRole))
        ->create(['expires_at' => now()->addMonth(), ...$attributes]);
}

/**
 * @return list<int>
 */
function entitledRoleIds(Account $account): array
{
    return array_column(app(EntitlementService::class)->for($account)->roles, 'id');
}

/**
 * @return array<string, string|null> Expiry of each permission node, keyed by node
 */
function entitledNodes(Account $account): array
{
    return collect(app(EntitlementService::class)->for($account)->permissionNodes)
        ->mapWithKeys(fn (PermissionNode $it): array => [$it->node => $it->expiresAt?->toDateTimeString()])
        ->all();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function grantPerkTo(Account $account, Perk $perk, array $attributes = []): PerkGrant
{
    return PerkGrant::factory()->for($account)->for($perk)->create($attributes);
}

beforeEach(function () {
    $this->travelTo('2026-05-10 12:00:00');
    $this->account = Account::factory()->create();
});

it('falls back to the default role when the account has no roles', function () {
    $default = Role::factory()->member()->create();

    expect(entitledRoleIds($this->account))->toBe([$default->id]);
});

it('grants no roles when the account has none and there is no default role', function () {
    expect(entitledRoleIds($this->account))->toBe([]);
});

it('combines assigned roles with the roles of active donation tiers', function () {
    Role::factory()->member()->create();
    $builder = Role::factory()->create();
    $copper = Role::factory()->create();
    $this->account->roles()->attach($builder);
    grantDonationTier($this->account, $copper);

    expect(entitledRoleIds($this->account))->toBe([$builder->id, $copper->id]);
});

it('grants a donation tier only while its perk is active', function (array $perk, bool $isGranted) {
    $copper = Role::factory()->create();
    grantDonationTier($this->account, $copper, $perk);

    expect(entitledRoleIds($this->account))->toBe($isGranted ? [$copper->id] : []);
})->with([
    'expires in a second' => [['expires_at' => '2026-05-10 12:00:01'], true],
    'expires now' => [['expires_at' => '2026-05-10 12:00:00'], false],
    'never expires' => [['expires_at' => null], true],
    'deactivated' => [['is_active' => false], false],
    'deactivated and never expires' => [['is_active' => false, 'expires_at' => null], false],
]);

it('counts a role once when it is both assigned and granted by donation tiers', function () {
    $role = Role::factory()->create(['name' => 'copper', 'additional_homes' => 4]);
    $this->account->roles()->attach($role);
    grantDonationTier($this->account, $role);
    grantDonationTier($this->account, $role);

    $entitlements = app(EntitlementService::class)->for($this->account);

    expect(array_column($entitlements->roles, 'id'))->toBe([$role->id])
        ->and($entitlements->homes->total())->toBe(4);
});

it('adds up homes from every role and leaves out roles without any', function () {
    $builder = Role::factory()->create(['name' => 'builder', 'additional_homes' => 3]);
    $trusted = Role::factory()->create(['name' => 'trusted', 'additional_homes' => null]);
    $copper = Role::factory()->create(['name' => 'copper', 'additional_homes' => 5]);
    $this->account->roles()->attach([$builder->id, $trusted->id]);
    grantDonationTier($this->account, $copper);

    $homes = app(EntitlementService::class)->for($this->account)->homes;

    expect($homes->sources)->toBe(['builder' => 3, 'copper' => 5])
        ->and($homes->total())->toBe(8);
});

it('does not make the account staff or admin through a donation tier', function () {
    $this->account->roles()->attach(Role::factory()->create());
    grantDonationTier($this->account, Role::factory()->administrator()->create());

    app(EntitlementService::class)->for($this->account);

    expect($this->account->isAdmin())->toBeFalse()
        ->and($this->account->isStaff())->toBeFalse();
});

it('keeps the default role for an account that only has donor roles', function () {
    $default = Role::factory()->member()->create();
    $donor = Role::factory()->donor()->create();
    $this->account->roles()->attach($donor);

    expect(entitledRoleIds($this->account))->toBe([$default->id, $donor->id]);
});

it('grants a perk\'s permission nodes until its grace period ends', function (array $grant, array $expected) {
    $perk = Perk::factory()->create();
    $perk->permissions()->create(['node' => 'pcbridge.build.nightvision']);
    grantPerkTo($this->account, $perk, $grant);

    expect(entitledNodes($this->account))->toBe($expected);
})->with([
    'permanent' => [
        ['expires_at' => null],
        ['pcbridge.build.nightvision' => null],
    ],
    'not expired' => [
        ['expires_at' => '2026-05-11 12:00:00'],
        ['pcbridge.build.nightvision' => '2026-05-12 00:00:00'],
    ],
    'last second of the grace period' => [
        ['starts_at' => '2026-04-10 00:00:01', 'expires_at' => '2026-05-10 00:00:01'],
        ['pcbridge.build.nightvision' => '2026-05-10 12:00:01'],
    ],
    'grace period over' => [
        ['starts_at' => '2026-04-10 00:00:00', 'expires_at' => '2026-05-10 00:00:00'],
        [],
    ],
    'not started' => [
        ['starts_at' => '2026-05-10 12:00:01', 'expires_at' => '2026-06-10 12:00:00'],
        [],
    ],
    'revoked' => [
        ['revoked_at' => '2026-05-10 11:00:00'],
        [],
    ],
]);

it('keeps a renewed perk\'s nodes until the last grant ends', function () {
    $perk = Perk::factory()->create();
    $perk->permissions()->create(['node' => 'pcbridge.build.nightvision']);
    grantPerkTo($this->account, $perk, ['expires_at' => '2026-06-10 12:00:00']);
    grantPerkTo($this->account, $perk, ['starts_at' => '2026-06-10 12:00:00', 'expires_at' => '2026-07-10 12:00:00']);

    expect(entitledNodes($this->account))->toBe(['pcbridge.build.nightvision' => '2026-07-11 00:00:00']);
});

it('lists a node granted by several perks once with the longest expiry', function (?string $firstExpiry, ?string $secondExpiry, ?string $expected) {
    foreach ([$firstExpiry, $secondExpiry] as $expiresAt) {
        $perk = Perk::factory()->create();
        $perk->permissions()->create(['node' => 'pcbridge.build.nightvision']);
        grantPerkTo($this->account, $perk, ['expires_at' => $expiresAt]);
    }

    expect(entitledNodes($this->account))->toBe(['pcbridge.build.nightvision' => $expected]);
})->with([
    'later second' => ['2026-06-10 12:00:00', '2026-07-10 12:00:00', '2026-07-11 00:00:00'],
    'later first' => ['2026-07-10 12:00:00', '2026-06-10 12:00:00', '2026-07-11 00:00:00'],
    'permanent second' => ['2026-06-10 12:00:00', null, null],
    'permanent first' => [null, '2026-06-10 12:00:00', null],
]);

it('stops granting a node that is no longer on the allowlist', function () {
    $perk = Perk::factory()->create();
    DB::table('perk_permissions')->insert(['perk_id' => $perk->id, 'node' => 'group.admin']);
    grantPerkTo($this->account, $perk);

    expect(entitledNodes($this->account))->toBe([]);
});

it('adds up the homes of every active unit of a stackable perk', function () {
    $this->account->roles()->attach(Role::factory()->create(['name' => 'builder', 'additional_homes' => 3]));
    $homePack = Perk::factory()->stackable()->create(['name' => 'Home pack', 'additional_homes' => 5]);
    grantPerkTo($this->account, $homePack, ['quantity' => 2]);
    grantPerkTo($this->account, $homePack, ['expires_at' => '2026-06-10 12:00:00']);
    PerkGrant::factory()->for($this->account)->for($homePack)->revoked()->create();

    $homes = app(EntitlementService::class)->for($this->account)->homes;

    expect($homes->sources)->toBe(['builder' => 3, 'Home pack' => 15])
        ->and($homes->total())->toBe(18);
});

it('counts the homes of an extending perk once while a renewal overlaps the grace period', function () {
    $perk = Perk::factory()->create(['additional_homes' => 5]);
    grantPerkTo($this->account, $perk, ['starts_at' => '2026-04-10 06:00:00', 'expires_at' => '2026-05-10 06:00:00']);
    grantPerkTo($this->account, $perk, ['starts_at' => '2026-05-10 11:00:00', 'expires_at' => '2026-06-10 11:00:00']);

    expect(app(EntitlementService::class)->for($this->account)->homes->total())->toBe(5);
});

it('does not grant perks that belong to another account', function () {
    grantPerkTo(Account::factory()->create(), Perk::factory()->create(['additional_homes' => 5]));

    expect(app(EntitlementService::class)->for($this->account)->homes->total())->toBe(0);
});

it('lists the LuckPerms group of each role with the expiry of what granted it', function (array $builder, array $copper, array $expected) {
    $this->account->roles()->attach(Role::factory()->create($builder));
    grantDonationTier($this->account, Role::factory()->create($copper), ['expires_at' => '2026-06-10 12:00:00']);
    grantDonationTier($this->account, Role::factory()->create($copper), ['expires_at' => '2026-07-10 12:00:00']);

    $groups = collect(app(EntitlementService::class)->for($this->account)->permissionGroups)
        ->mapWithKeys(fn (PermissionGroup $it): array => [$it->name => $it->expiresAt?->toDateTimeString()])
        ->all();

    expect($groups)->toBe($expected);
})->with([
    'separate groups' => [
        ['minecraft_name' => 'builder'],
        ['minecraft_name' => 'copper_tier'],
        ['builder' => null, 'copper_tier' => '2026-07-10 12:00:00'],
    ],
    'same group' => [
        ['minecraft_name' => 'shared'],
        ['minecraft_name' => 'shared'],
        ['shared' => null],
    ],
    'role without a group' => [
        ['minecraft_name' => null],
        ['minecraft_name' => 'copper_tier'],
        ['copper_tier' => '2026-07-10 12:00:00'],
    ],
]);

it('lists a cosmetic granted by several perks once with the longest expiry', function () {
    foreach (['2026-06-10 12:00:00', '2026-07-10 12:00:00'] as $expiresAt) {
        $perk = Perk::factory()->create();
        $perk->cosmetics()->attach(Cosmetic::where('key', 'trail.flame')->sole());
        grantPerkTo($this->account, $perk, ['expires_at' => $expiresAt]);
    }
    $revokedPerk = Perk::factory()->create();
    $revokedPerk->cosmetics()->attach(Cosmetic::where('key', 'pet.cat')->sole());
    PerkGrant::factory()->for($this->account)->for($revokedPerk)->revoked()->create();

    $cosmetics = collect(app(EntitlementService::class)->for($this->account)->cosmetics)
        ->mapWithKeys(fn (OwnedCosmetic $it): array => [$it->id => $it->expiresAt?->toDateTimeString()])
        ->all();

    expect($cosmetics)->toBe(['trail.flame' => '2026-07-11 00:00:00']);
});
