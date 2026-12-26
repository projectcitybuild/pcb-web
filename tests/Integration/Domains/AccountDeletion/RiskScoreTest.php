<?php

use App\Domains\AccountDeletion\Data\DeletionRiskLevel;
use App\Domains\AccountDeletion\Services\AccountDeletionRiskScorer;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Models\Account;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\Payment;
use App\Models\PlayerReport;
use App\Models\PlayerWarning;
use App\Models\SecurityAlert;

beforeEach(function () {
    $this->account = Account::factory()->create();
    $this->player = MinecraftPlayer::factory()->for($this->account)->create();
});

function assessment()
{
    $scorer = app(AccountDeletionRiskScorer::class);

    return $scorer->assess(test()->account, $scorer->playerIdsFor(test()->account));
}

function warn(int $count): void
{
    PlayerWarning::factory()->count($count)->warnedPlayer(test()->player)->warnedBy(test()->player)->create(['created_at' => now()]);
}

function banned(array $attributes): void
{
    GamePlayerBan::factory()->bannedPlayer(test()->player)->bannedByConsole()->create($attributes);
}

it('is high risk from 50 points', function (int $warnings, bool $isReported, int $score, DeletionRiskLevel $level) {
    warn($warnings);
    if ($isReported) {
        PlayerReport::factory()->create(['reported_player_name' => $this->player->alias]);
    }

    expect(assessment()->score())->toBe($score)
        ->and(assessment()->level())->toBe($level);
})->with([
    'nothing on record' => [0, false, 0, DeletionRiskLevel::LOW],
    'one report alone' => [0, true, 30, DeletionRiskLevel::LOW],
    'three warnings' => [3, false, 45, DeletionRiskLevel::LOW],
    'four warnings' => [4, false, 60, DeletionRiskLevel::HIGH],
    'report and two warnings' => [2, true, 60, DeletionRiskLevel::HIGH],
]);

it('weighs a ban by how recent it is', function (Closure $attributes, int $score) {
    $this->freezeSecond();
    banned($attributes());

    expect(assessment()->score())->toBe($score);
})->with([
    'still active, however old' => [fn () => ['created_at' => now()->subYears(3)], 50],
    'lifted, 12 months old' => [fn () => ['created_at' => now()->subMonths(12), 'unbanned_at' => now(), 'unban_type' => UnbanType::MANUAL], 50],
    'lifted, over 12 months old' => [fn () => ['created_at' => now()->subMonths(12)->subSecond(), 'unbanned_at' => now(), 'unban_type' => UnbanType::MANUAL], 30],
    'overturned on appeal' => [fn () => ['created_at' => now(), 'unbanned_at' => now(), 'unban_type' => UnbanType::APPEALED], 0],
]);

it('counts a payment dispute but not a refund', function (string $reason, int $score) {
    Payment::factory()->create(['account_id' => $this->account->id, 'reversed_at' => now(), 'reversal_reason' => $reason]);

    expect(assessment()->score())->toBe($score);
})->with([['disputed', 50], ['refunded', 0]]);

it('counts open security alerts, apart from those raised by deletion itself', function () {
    SecurityAlert::factory()->create(['player_uuid' => $this->player->uuid, 'type' => AccountDeletionRiskScorer::ALERT_TYPE]);
    expect(assessment()->score())->toBe(0);

    SecurityAlert::factory()->create(['player_uuid' => $this->player->uuid]);
    expect(assessment()->score())->toBe(50);
});

it('still counts a player that was unlinked before the deletion', function () {
    config(['audit.console' => true]);
    banned(['created_at' => now()]);
    $this->player->update(['account_id' => null]);

    expect(assessment()->score())->toBe(50);
});
