<?php

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Perks\Data\PerkStacking;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Cosmetic;
use App\Models\Perk;
use App\Models\PerkGrant;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false, 'audit.console' => true]);
    $this->editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function perkForm(array $overrides = []): array
{
    return [
        'name' => 'Night vision',
        'description' => 'See in the dark',
        'additional_homes' => 0,
        'stacking' => PerkStacking::EXTEND->value,
        'max_quantity' => null,
        'permission_nodes' => ['pcbridge.build.nightvision'],
        'cosmetic_ids' => [],
        ...$overrides,
    ];
}

it('creates a perk with its permission nodes', function () {
    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PERKS_STORE), perkForm())
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PERKS_INDEX));

    $perk = Perk::sole();
    expect($perk->name)->toBe('Night vision')
        ->and($perk->permissions()->pluck('node')->all())->toBe(['pcbridge.build.nightvision'])
        ->and($perk->audits()->where('event', 'sync')->sole()->new_values)
        ->toBe(['permission_nodes' => ['pcbridge.build.nightvision']]);
});

it('rejects an invalid perk', function (array $overrides, string $field) {
    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PERKS_STORE), perkForm($overrides))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount(Perk::tableName(), 0);
})->with([
    'node outside the allowlist' => [['permission_nodes' => ['group.admin']], 'permission_nodes.0'],
    'limit on a perk that adds time' => [['max_quantity' => 3], 'max_quantity'],
]);

it('syncs only current holders when what the perk grants changes', function () {
    $perk = Perk::factory()->create();
    $holder = PerkGrant::factory()->for($perk)->create();
    PerkGrant::factory()->for($perk)->revoked()->create();
    Event::fake([EntitlementsChanged::class]);

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PERKS_UPDATE, $perk), perkForm())
        ->assertSessionHasNoErrors();

    Event::assertDispatchedTimes(EntitlementsChanged::class, 1);
    Event::assertDispatched(EntitlementsChanged::class, fn (EntitlementsChanged $event): bool => $event->accountId === $holder->account_id);
});

it('grants cosmetics to current holders, and keeps a retired one that the perk already has', function () {
    $retired = Cosmetic::factory()->published()->create(['retired_at' => now()]);
    $added = Cosmetic::factory()->published()->create();
    $perk = Perk::factory()->create();
    $perk->cosmetics()->attach($retired);
    $holder = PerkGrant::factory()->for($perk)->create();
    Event::fake([EntitlementsChanged::class]);

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PERKS_UPDATE, $perk), perkForm(['permission_nodes' => [], 'cosmetic_ids' => [$retired->id, $added->id]]))
        ->assertSessionHasNoErrors();

    expect($perk->cosmetics()->pluck('key')->all())->toEqualCanonicalizing([$retired->key, $added->key])
        ->and($perk->audits()->where('event', 'sync')->sole()->new_values)->toBe(['cosmetics' => [$added->key]]);
    Event::assertDispatched(EntitlementsChanged::class, fn (EntitlementsChanged $event): bool => $event->accountId === $holder->account_id);
});

it('refuses cosmetics that cannot be sold', function (Closure $createCosmetic) {
    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PERKS_STORE), perkForm(['cosmetic_ids' => [$createCosmetic()->id]]))
        ->assertSessionHasErrors('cosmetic_ids.0');
})->with([
    'draft' => [fn () => Cosmetic::factory()->create()],
    'retired' => [fn () => Cosmetic::factory()->published()->create(['retired_at' => now()])],
]);

it('does not sync holders when only the description changes', function () {
    $perk = Perk::factory()->create();
    PerkGrant::factory()->for($perk)->create();
    Event::fake([EntitlementsChanged::class]);

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PERKS_UPDATE, $perk), perkForm(['permission_nodes' => []]))
        ->assertSessionHasNoErrors();

    Event::assertNotDispatched(EntitlementsChanged::class);
});

it('keeps how a granted perk stacks', function () {
    $perk = Perk::factory()->create();
    PerkGrant::factory()->for($perk)->create();

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PERKS_UPDATE, $perk), perkForm(['stacking' => PerkStacking::STACK->value]))
        ->assertSessionHasErrors('stacking');
});

it('deletes only perks that were never granted', function () {
    $unused = Perk::factory()->create();
    $granted = PerkGrant::factory()->create()->perk;

    $this->actingAs($this->editor)->delete(route(RoutesWebAdmin::MANAGE_PERKS_DESTROY, $unused))->assertSessionHasNoErrors();
    $this->delete(route(RoutesWebAdmin::MANAGE_PERKS_DESTROY, $granted))->assertSessionHasErrors('name');

    $this->assertModelMissing($unused);
    $this->assertModelExists($granted);
});

it('separates viewing perks from editing them', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);
    $perk = Perk::factory()->create();

    $this->actingAs($viewer)->get(route(RoutesWebAdmin::MANAGE_PERKS_INDEX))->assertOk();
    $this->get(route(RoutesWebAdmin::MANAGE_PERKS_EDIT, $perk))->assertForbidden();
    $this->put(route(RoutesWebAdmin::MANAGE_PERKS_UPDATE, $perk), perkForm())->assertForbidden();
    $this->delete(route(RoutesWebAdmin::MANAGE_PERKS_DESTROY, $perk))->assertForbidden();
});

it('renders the edit form with the perk', function () {
    $perk = Perk::factory()->create(['name' => 'Home pack']);

    $this->actingAs($this->editor)
        ->get(route(RoutesWebAdmin::MANAGE_PERKS_EDIT, $perk))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Perks/PerkEdit')
            ->where('perk.name', 'Home pack')
            ->where('perk.is_deletable', true)
            ->where('allowed_permission_nodes', config('perks.allowed_permission_nodes'))
        );
});
