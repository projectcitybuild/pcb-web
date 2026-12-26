<?php

use App\Domains\Milestones\Data\MilestoneType;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Milestone;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('lists milestones by type and threshold with how many accounts reached them', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::MILESTONES_VIEW->value]);
    Milestone::factory()->create(['type' => MilestoneType::PLAY_TIME, 'threshold' => 1000]);
    $fiveYears = Milestone::factory()->create(['type' => MilestoneType::ACCOUNT_AGE, 'threshold' => 5]);
    Milestone::factory()->create(['type' => MilestoneType::ACCOUNT_AGE, 'threshold' => 1]);
    $fiveYears->accountMilestones()->create(['account_id' => Account::factory()->create()->id, 'reached_at' => now()]);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX))
        ->assertOk()
        ->assertJsonPath('data.*.requirement', ['1 year', '5 years', '1,000 hours'])
        ->assertJsonPath('data.*.accounts_count', [0, 1, 0]);
});

it('creates, updates and deletes a milestone', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::MILESTONES_EDIT->value]));
    $attributes = ['type' => 'play_time', 'threshold' => 100, 'display_name' => 'Regular', 'unicode_icon' => '★'];

    $this->get(route('manage.milestones.create'))->assertOk();
    $this->post(route('manage.milestones.store'), $attributes)
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_MILESTONES_INDEX))
        ->assertSessionHasNoErrors();
    $milestone = Milestone::sole();
    expect($milestone->only(array_keys($attributes)))->toBe([...$attributes, 'type' => MilestoneType::PLAY_TIME]);

    $this->get(route(RoutesWebAdmin::MANAGE_MILESTONES_EDIT, $milestone))->assertOk();
    $this->put(route('manage.milestones.update', $milestone), [...$attributes, 'threshold' => 200])
        ->assertSessionHasNoErrors();
    expect($milestone->refresh()->threshold)->toBe(200);

    $this->delete(route('manage.milestones.destroy', $milestone));
    $this->assertModelMissing($milestone);
});

it('rejects an invalid requirement', function (mixed $type, int $threshold, string $invalidField) {
    Milestone::factory()->create(['type' => MilestoneType::ACCOUNT_AGE, 'threshold' => 5]);

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::MILESTONES_EDIT->value]))
        ->post(route('manage.milestones.store'), [
            'type' => $type,
            'threshold' => $threshold,
            'display_name' => 'Name',
            'unicode_icon' => '★',
        ])
        ->assertSessionHasErrors($invalidField);
})->with([
    'unknown type' => ['unknown', 5, 'type'],
    'type that is not text' => [['account_age'], 5, 'type'],
    'same type and threshold' => ['account_age', 5, 'threshold'],
    'above the maximum of the type' => ['account_age', 101, 'threshold'],
]);

it('allows only the appearance to change once an account has reached the milestone', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::MILESTONES_EDIT->value]));
    $milestone = Milestone::factory()->create(['type' => MilestoneType::ACCOUNT_AGE, 'threshold' => 5]);
    $milestone->accountMilestones()->create(['account_id' => Account::factory()->create()->id, 'reached_at' => now()]);
    $attributes = ['type' => 'account_age', 'threshold' => 5, 'display_name' => 'Renamed', 'unicode_icon' => '★'];

    $this->put(route('manage.milestones.update', $milestone), [...$attributes, 'threshold' => 6])->assertSessionHasErrors('threshold');
    $this->put(route('manage.milestones.update', $milestone), [...$attributes, 'type' => 'play_time'])->assertSessionHasErrors('type');
    $this->put(route('manage.milestones.update', $milestone), $attributes)->assertSessionHasNoErrors();

    expect($milestone->refresh()->display_name)->toBe('Renamed');
});

it('forbids changing milestones without the edit permission', function () {
    $milestone = Milestone::factory()->create();
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::MILESTONES_VIEW->value]));

    $this->get(route('manage.milestones.create'))->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_MILESTONES_EDIT, $milestone))->assertForbidden();
    $this->put(route('manage.milestones.update', $milestone), [])->assertForbidden();
    $this->delete(route('manage.milestones.destroy', $milestone))->assertForbidden();
});
