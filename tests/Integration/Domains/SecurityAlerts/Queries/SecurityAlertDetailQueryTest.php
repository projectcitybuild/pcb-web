<?php

use App\Domains\SecurityAlerts\Queries\SecurityAlertDetailQuery;
use App\Models\Audit;
use App\Models\MinecraftPlayer;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

function createPlayerAudit(MinecraftPlayer $player, string $event, string $createdAt): Audit
{
    $audit = new Audit([
        'event' => $event,
        'auditable_type' => $player->getMorphClass(),
        'auditable_id' => $player->getKey(),
        'old_values' => [],
        'new_values' => [],
    ]);
    $audit->created_at = $createdAt;
    $audit->save();

    return $audit;
}

it('returns no related audits when the alert has no player', function () {
    $alert = SecurityAlert::factory()->create(['player_uuid' => null]);

    expect(app(SecurityAlertDetailQuery::class)->relatedAudits($alert))->toBe([]);
});

it('returns no related audits when the alert player is unknown', function () {
    $alert = SecurityAlert::factory()->create(['player_uuid' => '069a79f444e94726a5befca90e38aaf5']);

    expect(app(SecurityAlertDetailQuery::class)->relatedAudits($alert))->toBe([]);
});

it('returns the alert player\'s audits newest first', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $older = createPlayerAudit($player, 'created', '2026-12-20 10:00:00');
    $newer = createPlayerAudit($player, 'updated', '2026-12-21 10:00:00');
    createPlayerAudit(MinecraftPlayer::factory()->create(), 'updated', '2026-12-21 11:00:00');
    $alert = SecurityAlert::factory()->create(['player_uuid' => '069a79f444e94726a5befca90e38aaf5']);

    $audits = app(SecurityAlertDetailQuery::class)->relatedAudits($alert);

    expect($audits)->toBe([
        ['id' => $newer->id, 'event' => 'updated', 'created_at' => '2026-12-21T10:00:00+00:00'],
        ['id' => $older->id, 'event' => 'created', 'created_at' => '2026-12-20T10:00:00+00:00'],
    ]);
});

it('limits related audits to the 25 most recent', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $oldest = createPlayerAudit($player, 'created', '2026-12-01 00:00:00');
    foreach (range(1, 25) as $hour) {
        createPlayerAudit($player, 'updated', sprintf('2026-12-21 %02d:00:00', $hour - 1));
    }
    $alert = SecurityAlert::factory()->create(['player_uuid' => '069a79f444e94726a5befca90e38aaf5']);

    $audits = app(SecurityAlertDetailQuery::class)->relatedAudits($alert);

    expect($audits)->toHaveCount(25)
        ->and(array_column($audits, 'id'))->not->toContain($oldest->id);
});

it('returns only the alert\'s activities newest first', function () {
    $alert = SecurityAlert::factory()->create();
    $this->travelTo('2026-12-20 10:00:00');
    $older = SecurityAlertActivity::factory()->for($alert, 'alert')->create();
    $this->travelTo('2026-12-21 10:00:00');
    $newer = SecurityAlertActivity::factory()->for($alert, 'alert')->create();
    SecurityAlertActivity::factory()->create();

    $activities = app(SecurityAlertDetailQuery::class)->recentActivities($alert);

    expect($activities->pluck('id')->all())->toBe([$newer->id, $older->id])
        ->and($activities->first()->relationLoaded('account'))->toBeTrue();
});
