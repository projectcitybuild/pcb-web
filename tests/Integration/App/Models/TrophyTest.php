<?php

use App\Models\Account;
use App\Models\Event;
use App\Models\Trophy;

it('belongs to an account and is removed with it', function () {
    $account = Account::factory()->create();
    $trophy = Trophy::factory()->for($account)->create();
    $otherTrophy = Trophy::factory()->create();

    expect($account->trophies->modelKeys())->toBe([$trophy->id]);

    $account->delete();

    expect(Trophy::pluck('id')->all())->toBe([$otherTrophy->id]);
});

it('can belong to an event', function () {
    $event = Event::factory()->create();
    $trophy = Trophy::factory()->for($event)->create();
    $trophyWithoutEvent = Trophy::factory()->create([
        'event_id' => null,
        'event_name' => 'Build-Off 2015',
    ]);

    expect($event->trophies->modelKeys())->toBe([$trophy->id])
        ->and($trophy->event->is($event))->toBeTrue()
        ->and($trophyWithoutEvent->event)->toBeNull();
});
