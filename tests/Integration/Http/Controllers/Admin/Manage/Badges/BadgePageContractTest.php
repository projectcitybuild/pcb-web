<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('renders the badge edit form with the badge', function () {
    config(['inertia.ssr.enabled' => false]);

    $manager = $this->createStaffAccountWithPermissions([
        WebManagePermission::BADGES_VIEW->value,
        WebManagePermission::BADGES_EDIT->value,
    ]);
    $badge = Badge::factory()->create(['display_name' => 'Contract Badge']);
    $account = Account::factory()->create();
    $account->badges()->attach($badge);

    $this->actingAs($manager)
        ->get(route(RoutesWebAdmin::MANAGE_BADGES_EDIT, $badge))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Badges/BadgeEdit')
            ->where('badge.id', $badge->id)
            ->where('badge.display_name', 'Contract Badge')
            ->missing('badge.pivot')
        );
});
