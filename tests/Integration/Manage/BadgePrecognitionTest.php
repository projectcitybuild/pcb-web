<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Badge;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    $this->manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::BADGES_VIEW->value,
        WebManagePermission::BADGES_EDIT->value,
    ]);
});

it('reports validation errors for a precognitive badge request without saving', function () {
    $this->actingAs($this->manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => '', 'unicode_icon' => '★'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['display_name']);

    expect(Badge::count())->toBe(0);
});

it('succeeds a valid precognitive badge request without saving', function () {
    $this->actingAs($this->manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★'])
        ->assertNoContent()
        ->assertHeader('Precognition-Success', 'true');

    expect(Badge::count())->toBe(0);
});

it('validates only the requested fields on a precognitive badge request', function () {
    $this->actingAs($this->manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => 'Builder'], ['Precognition-Validate-Only' => 'display_name'])
        ->assertNoContent();
});

it('forbids precognitive badge validation without the edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($viewer)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★'])
        ->assertForbidden();
});

it('creates and updates badges and treats an unchecked box as not hidden', function () {
    $manager = $this->manager;

    $this->actingAs($manager)
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★', 'list_hidden' => '0'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_BADGES_INDEX));

    $badge = Badge::firstOrFail();
    expect($badge->list_hidden)->toBeFalse();

    $this->actingAs($manager)
        ->put(route('manage.badges.update', $badge), ['display_name' => 'Master', 'unicode_icon' => '★', 'list_hidden' => '1'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_BADGES_INDEX));

    expect($badge->refresh()->display_name)->toBe('Master')
        ->and($badge->list_hidden)->toBeTrue();
});
