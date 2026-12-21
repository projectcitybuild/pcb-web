<?php

use App\Domains\Permissions\WebManagePermission;
use App\Models\Badge;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('reports validation errors for a precognitive badge request without saving', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);

    $this->actingAs($manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => '', 'unicode_icon' => '★'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['display_name']);

    expect(Badge::count())->toBe(0);
});

it('succeeds a valid precognitive badge request without saving', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_EDIT->value]);

    $this->actingAs($manager)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★'])
        ->assertNoContent()
        ->assertHeader('Precognition-Success', 'true');

    expect(Badge::count())->toBe(0);
});

it('forbids precognitive badge validation without the edit permission', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);

    $this->actingAs($viewer)
        ->withPrecognition()
        ->withHeader('Accept', 'application/json')
        ->post(route('manage.badges.store'), ['display_name' => 'Builder', 'unicode_icon' => '★'])
        ->assertForbidden();
});
