<?php

use App\Models\ScheduledTaskRun;

it('prunes scheduled task runs started at least one month ago while retaining newer runs', function () {
    $this->travelTo('2026-11-23 02:00:00');

    $expiredRun = ScheduledTaskRun::factory()->create(['started_at' => '2026-10-23 02:00:00']);
    $retainedRun = ScheduledTaskRun::factory()->create(['started_at' => '2026-10-23 02:00:01']);

    $this->artisan('model:prune', ['--model' => [ScheduledTaskRun::class]])
        ->assertExitCode(0);

    $this->assertModelMissing($expiredRun);
    $this->assertModelExists($retainedRun);
});
