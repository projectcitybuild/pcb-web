<?php

use App\Models\PlayerOpElevation;

it('scopes active elevations to those ending strictly after now', function () {
    $this->travelTo('2026-12-21 10:00:00');
    $active = PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 10:00:01']);
    PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 10:00:00']);
    PlayerOpElevation::factory()->create(['ended_at' => '2026-12-21 09:59:59']);

    $activeIds = PlayerOpElevation::query()->whereActive()->pluck('id')->all();

    expect($activeIds)->toBe([$active->id]);
});

it('falls back to the elevation ID when the player no longer exists', function () {
    $elevation = PlayerOpElevation::factory()->create();
    $elevation->setRelation('player', null);

    expect($elevation->getActivitySubjectName())->toBe("OP elevation #{$elevation->id}")
        ->and($elevation->getActivitySubjectLink())->toBeNull();
});
