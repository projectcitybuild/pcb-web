<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['audit.console' => true]);
});

it('records account activation as a manual audit event', function () {
    $actor = $this->adminAccount();
    $account = Account::factory()->create(['activated' => false]);

    $this->actingAs($actor)
        ->post('/manage/accounts/'.$account->id.'/activate')
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $audit = $account->audits()->where('event', 'manually activated')->firstOrFail();

    expect($account->fresh()->activated)->toBeTrue();
    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->old_values)->toBe(['activated' => false]);
    expect($audit->new_values)->toBe(['activated' => true]);
    expect($account->audits()->where('event', 'updated')->exists())->toBeFalse();
});

it('records account deactivation as a manual audit event', function () {
    $actor = $this->adminAccount();
    $account = Account::factory()->create(['activated' => true]);

    $this->actingAs($actor)
        ->delete('/manage/accounts/'.$account->id.'/activate')
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account));

    $audit = $account->audits()->where('event', 'manually deactivated')->firstOrFail();

    expect($account->fresh()->activated)->toBeFalse();
    expect($audit->user_id)->toBe($actor->getAuthIdentifier());
    expect($audit->old_values)->toBe(['activated' => true]);
    expect($audit->new_values)->toBe(['activated' => false]);
    expect($account->audits()->where('event', 'updated')->exists())->toBeFalse();
});

it('forbids a non-admin from deactivating a staff member', function (string $staffAccount) {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->{$staffAccount}();

    $this->actingAs($editor)
        ->delete('/manage/accounts/'.$staff->id.'/activate')
        ->assertForbidden();

    expect($staff->fresh()->activated)->toBeTrue();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);

it('forbids a non-admin from activating a staff member', function (string $staffAccount) {
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->{$staffAccount}();
    $staff->forceFill(['activated' => false])->save();

    $this->actingAs($editor)
        ->post('/manage/accounts/'.$staff->id.'/activate')
        ->assertForbidden();

    expect($staff->fresh()->activated)->toBeFalse();
})->with(['administrator' => 'adminAccount', 'other staff' => 'staffAccount']);
