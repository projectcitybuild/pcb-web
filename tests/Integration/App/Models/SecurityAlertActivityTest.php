<?php

use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

it('relates an activity to its alert and author and decodes its metadata', function () {
    $alert = SecurityAlert::factory()->create();
    $activity = SecurityAlertActivity::factory()->for($alert, 'alert')->create([
        'action' => 'closed',
        'metadata' => ['resolution_reason' => 'false_positive'],
    ]);

    $activity = $activity->fresh();

    expect($activity->alert->is($alert))->toBeTrue()
        ->and($activity->account)->not->toBeNull()
        ->and($activity->metadata)->toBe(['resolution_reason' => 'false_positive']);
});
