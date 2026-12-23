<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

it('gives every scheduled task a title for the background jobs page', function () {
    $tasks = collect(app(Schedule::class)->events());

    $untitledTasks = $tasks
        ->filter(fn (Event $task): bool => blank($task->attributes['admin_title'] ?? null))
        ->map(fn (Event $task): string => $task->getSummaryForDisplay())
        ->values();

    expect($tasks)->not->toBeEmpty()
        ->and($untitledTasks->all())->toBe([]);
});

it('schedules the purge of expired login tokens', function () {
    $task = collect(app(Schedule::class)->events())
        ->first(fn (Event $task): bool => str_contains((string) $task->command, 'passport:purge'));

    expect($task?->expression)->toBe('0 * * * *');
});
