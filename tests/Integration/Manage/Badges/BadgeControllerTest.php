<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists badges with their account counts', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $badge = Badge::factory()->create(['display_name' => 'Veteran']);
    Account::factory()->count(2)->create()->each(fn (Account $account) => $account->badges()->attach($badge));

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_BADGES_INDEX))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.display_name', 'Veteran')
        ->assertJsonPath('data.0.accounts_count', 2);
});

it('forbids listing badges without the badge view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_BADGES_INDEX))
        ->assertForbidden();
});

it('renders the badge creation form', function () {
    config(['inertia.ssr.enabled' => false]);
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);

    $this->actingAs($manager)
        ->get(route('manage.badges.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Badges/BadgeCreate'));
});

it('creates a badge and treats an unchecked hidden box as visible', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);

    $this->actingAs($manager)
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★', 'list_hidden' => '0'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_BADGES_INDEX))
        ->assertSessionHas('success', 'Badge created successfully.');

    $badge = Badge::sole();
    expect($badge->display_name)->toBe('Builder')
        ->and($badge->unicode_icon)->toBe('★')
        ->and($badge->list_hidden)->toBeFalse();
});

it('updates a badge and hides it from the list', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);
    $badge = Badge::factory()->create(['display_name' => 'Builder', 'list_hidden' => false]);

    $this->actingAs($manager)
        ->put(route('manage.badges.update', $badge), ['display_name' => 'Master', 'unicode_icon' => '★', 'list_hidden' => '1'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_BADGES_INDEX))
        ->assertSessionHas('success', 'Badge updated successfully.');

    $badge->refresh();
    expect($badge->display_name)->toBe('Master')
        ->and($badge->list_hidden)->toBeTrue();
});

it('deletes a badge', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);
    $badge = Badge::factory()->create();

    $this->actingAs($manager)
        ->delete(route('manage.badges.destroy', $badge))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_BADGES_INDEX))
        ->assertSessionHas('success', 'Badge deleted successfully.');

    $this->assertModelMissing($badge);
});

it('forbids changing badges without the badge edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $badge = Badge::factory()->create(['display_name' => 'Builder']);

    $this->actingAs($viewer)
        ->put(route('manage.badges.update', $badge), ['display_name' => 'Master', 'unicode_icon' => '★'])
        ->assertForbidden();

    $this->actingAs($viewer)
        ->delete(route('manage.badges.destroy', $badge))
        ->assertForbidden();

    $this->assertModelExists($badge);
    expect($badge->fresh()->display_name)->toBe('Builder');
});
