<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('lists badge holders sorted by username', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value]);
    $badge = Badge::factory()->create();
    $zulu = Account::factory()->create(['username' => 'zulu']);
    $alpha = Account::factory()->create(['username' => 'alpha']);
    $zulu->badges()->attach($badge);
    $alpha->badges()->attach($badge);
    Account::factory()->create();

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS, [$badge, 'sort' => 'username', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.id', $alpha->id)
        ->assertJsonPath('data.1.id', $zulu->id);
});

it('forbids listing badge holders without the badge view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
    $badge = Badge::factory()->create();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS, $badge))
        ->assertForbidden();
});

it('shows holders\' full emails only to staff allowed to view emails', function (array $extraPermissions, string $expectedEmail) {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::BADGES_VIEW->value, ...$extraPermissions]);
    $badge = Badge::factory()->create();
    Account::factory()->create(['email' => 'alice@example.com'])->badges()->attach($badge);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_BADGES_ACCOUNTS, $badge))
        ->assertOk()
        ->assertJsonPath('data.0.email', $expectedEmail);
})->with([
    'without the email permission' => [[], 'a****@example.com'],
    'with the email permission' => [[WebManagePermission::ACCOUNTS_VIEW_EMAIL->value], 'alice@example.com'],
]);
