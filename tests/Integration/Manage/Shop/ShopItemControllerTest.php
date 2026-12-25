<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Perk;
use App\Models\ShopItem;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false, 'audit.console' => true]);
    $this->editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);
    $this->perk = Perk::factory()->create(['name' => 'Night vision']);
    $this->form = [
        'name' => 'Night pack',
        'description' => null,
        'price' => 250,
        'is_listed' => true,
        'perks' => [['perk_id' => $this->perk->id, 'duration_months' => 3]],
    ];
});

it('creates an item with its perks', function () {
    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_STORE), $this->form)
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_INDEX));

    $item = ShopItem::sole();
    expect($item)->name->toBe('Night pack')->price->toBe(250)->is_listed->toBeTrue();
    expect($item->perks()->sole())->perk_id->toBe($this->perk->id)->duration_months->toBe(3);
    expect($item->audits()->where('event', 'sync')->sole()->new_values)->toBe(['perks' => ['Night vision (3 months)']]);
});

it('shows an item in the edit form and saves the changes', function () {
    $item = ShopItem::factory()->create();
    $item->perks()->create(['perk_id' => $this->perk->id]);

    $this->actingAs($this->editor)
        ->get(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_EDIT, $item))
        ->assertInertia(fn (Assert $page) => $page
            ->component('ShopItems/ShopItemEdit')
            ->where('item.price', 300)
            ->where('item.perks.0.duration_label', 'Permanent')
            ->where('perks', [['id' => $this->perk->id, 'name' => 'Night vision']])
        );
    $this->put(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_UPDATE, $item), $this->form)->assertSessionHasNoErrors();

    expect($item->fresh()->price)->toBe(250)
        ->and($item->perks()->sole()->duration_months)->toBe(3);
});

it('rejects an item that costs nothing', function () {
    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_STORE), [...$this->form, 'price' => 0])
        ->assertSessionHasErrors('price');
});

it('forbids viewers from changing items', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_SHOP_ITEMS_UPDATE, ShopItem::factory()->create()), $this->form)
        ->assertForbidden();
});
