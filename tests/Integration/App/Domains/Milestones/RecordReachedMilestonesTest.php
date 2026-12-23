<?php

use App\Domains\Milestones\Data\MilestoneType;
use App\Domains\Milestones\UseCases\RecordReachedMilestones;
use App\Models\Account;
use App\Models\AccountMilestone;
use App\Models\Milestone;
use App\Models\MinecraftPlayer;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function () {
    $this->travelTo('2026-07-01 12:00:00');
});

it('records an account age with the exact time it was reached', function () {
    $milestone = Milestone::factory()->create(['type' => MilestoneType::ACCOUNT_AGE, 'threshold' => 5]);
    $account = Account::factory()->create(['created_at' => '2021-07-01 12:00:00']);
    Account::factory()->create(['created_at' => '2021-07-01 12:00:01']);

    expect(app(RecordReachedMilestones::class)->execute())->toBe(1);

    $reached = AccountMilestone::sole();
    expect($reached->account_id)->toBe($account->id)
        ->and($reached->milestone_id)->toBe($milestone->id)
        ->and($reached->reached_at->toDateTimeString())->toBe('2026-07-01 12:00:00');
});

it('adds up a stat across the players of an account', function (MilestoneType $type, string $column, int $needed) {
    Milestone::factory()->create(['type' => $type, 'threshold' => 10]);
    $reached = Account::factory()->create();
    MinecraftPlayer::factory()->for($reached)->create(['afk_time' => 0, $column => $needed - 1]);
    MinecraftPlayer::factory()->for($reached)->create(['afk_time' => 0, $column => 1]);
    MinecraftPlayer::factory()->for(Account::factory())->create(['afk_time' => 0, $column => $needed - 1]);
    MinecraftPlayer::factory()->create(['account_id' => null, 'afk_time' => 0, $column => $needed]);

    app(RecordReachedMilestones::class)->execute();

    $record = AccountMilestone::sole();
    expect($record->account_id)->toBe($reached->id)
        ->and($record->reached_at->toDateTimeString())->toBe('2026-07-01 12:00:00');
})->with([
    'play time' => [MilestoneType::PLAY_TIME, 'play_time', 36_000],
    'blocks placed' => [MilestoneType::BLOCKS_PLACED, 'blocks_placed', 10],
]);

it('does not count AFK time as play time', function () {
    Milestone::factory()->create(['type' => MilestoneType::PLAY_TIME, 'threshold' => 10]);
    MinecraftPlayer::factory()->for(Account::factory())->create(['play_time' => 40_000, 'afk_time' => 4_001]);
    $reached = Account::factory()->create();
    MinecraftPlayer::factory()->for($reached)->create(['play_time' => 40_000, 'afk_time' => 4_000]);
    // Servers report AFK time before the session ends, so it can be ahead of play time
    MinecraftPlayer::factory()->for($reached)->create(['play_time' => 0, 'afk_time' => 500]);

    app(RecordReachedMilestones::class)->execute();

    expect(AccountMilestone::sole()->account_id)->toBe($reached->id);
});

it('keeps a recorded milestone when run again after the account no longer qualifies', function () {
    Milestone::factory()->create(['type' => MilestoneType::BLOCKS_PLACED, 'threshold' => 10]);
    $player = MinecraftPlayer::factory()->for(Account::factory())->create(['blocks_placed' => 10]);
    app(RecordReachedMilestones::class)->execute();
    $firstRecord = AccountMilestone::sole();

    $this->travel(1)->hours();
    expect(app(RecordReachedMilestones::class)->execute())->toBe(0);

    $player->update(['blocks_placed' => 0]);
    app(RecordReachedMilestones::class)->execute();

    expect(AccountMilestone::sole()->is($firstRecord))->toBeTrue()
        ->and(AccountMilestone::sole()->reached_at->toDateTimeString())->toBe('2026-07-01 12:00:00');
});

it('is scheduled every hour', function () {
    $task = collect(app(Schedule::class)->events())
        ->first(fn (Event $task): bool => str_contains((string) $task->command, 'milestones:record'));

    expect($task?->expression)->toBe('0 * * * *');
});
