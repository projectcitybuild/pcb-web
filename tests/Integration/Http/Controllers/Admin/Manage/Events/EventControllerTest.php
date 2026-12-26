<?php

use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Event;
use App\Models\Trophy;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('creates an event', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::EVENTS_EDIT->value]))
        ->post(route('manage.events.store'), ['title' => 'Build-Off', 'starts_on' => '2026-07-01', 'ends_on' => '2026-07-01'])
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_EVENTS_INDEX))
        ->assertSessionHasNoErrors();

    $event = Event::sole();
    expect($event->title)->toBe('Build-Off')
        ->and($event->description)->toBeNull()
        ->and($event->starts_on->toDateString())->toBe('2026-07-01');
});

it('rejects an event that ends before it starts', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::EVENTS_EDIT->value]))
        ->post(route('manage.events.store'), ['title' => 'Build-Off', 'starts_on' => '2026-07-02', 'ends_on' => '2026-07-01'])
        ->assertSessionHasErrors('ends_on');
});

it('updates and deletes an event', function () {
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::EVENTS_EDIT->value]));
    $event = Event::factory()->create();

    $this->get(route(RoutesWebAdmin::MANAGE_EVENTS_EDIT, $event))->assertOk();
    $this->put(route('manage.events.update', $event), ['title' => 'Renamed', 'starts_on' => '2026-07-01', 'ends_on' => '2026-07-02'])
        ->assertSessionHasNoErrors();
    expect($event->refresh()->title)->toBe('Renamed');

    $this->delete(route('manage.events.destroy', $event))->assertRedirect(route(RoutesWebAdmin::MANAGE_EVENTS_INDEX));
    $this->assertModelMissing($event);
});

it('keeps an event that trophies were awarded for', function () {
    $event = Event::factory()->create();
    Trophy::factory()->for($event)->create();

    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::EVENTS_EDIT->value]))
        ->delete(route('manage.events.destroy', $event))
        ->assertSessionHasErrors('title');

    $this->assertModelExists($event);
});

it('forbids changing events without the edit permission', function () {
    $event = Event::factory()->create();
    $this->actingAs($this->createStaffAccountWithPermissions([WebManagePermission::EVENTS_VIEW->value]));

    $this->get(route('manage.events.create'))->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_EVENTS_EDIT, $event))->assertForbidden();
    $this->put(route('manage.events.update', $event), [])->assertForbidden();
    $this->delete(route('manage.events.destroy', $event))->assertForbidden();
});
