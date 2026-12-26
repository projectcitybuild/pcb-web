<?php

use App\Console\Commands\CloseStaleMinecraftSessions;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\Server;

function openSession(string $startsAt, string $lastSeenAt): MinecraftPlayerSession
{
    return MinecraftPlayerSession::create([
        'player_id' => MinecraftPlayer::factory()->create()->id,
        'server_id' => Server::factory()->create()->id,
        'starts_at' => $startsAt,
        'last_seen_at' => $lastSeenAt,
    ]);
}

it('closes a stale session when the player was last seen', function () {
    $this->travelTo('2026-12-21 10:30:00');
    $session = openSession(startsAt: '2026-12-21 09:00:00', lastSeenAt: '2026-12-21 10:00:00');

    $this->artisan(CloseStaleMinecraftSessions::class)->assertSuccessful();

    expect($session->refresh())
        ->ends_at->toDateTimeString()->toBe('2026-12-21 10:00:00')
        ->seconds->toBe(3600);
});

it('removes a stale session shorter than 20 seconds when the player had another session that day', function () {
    $this->travelTo('2026-12-21 10:30:00');
    $session = openSession(startsAt: '2026-12-21 10:00:00', lastSeenAt: '2026-12-21 10:00:19');
    MinecraftPlayerSession::create([
        'player_id' => $session->player_id,
        'seconds' => 60,
        'starts_at' => '2026-12-21 08:00:00',
        'ends_at' => '2026-12-21 08:01:00',
    ]);

    $this->artisan(CloseStaleMinecraftSessions::class)->assertSuccessful();

    $this->assertModelMissing($session);
});

it('keeps a stale session shorter than 20 seconds when it is the only session of the day', function () {
    $this->travelTo('2026-12-21 10:30:00');
    $session = openSession(startsAt: '2026-12-21 10:00:00', lastSeenAt: '2026-12-21 10:00:19');

    $this->artisan(CloseStaleMinecraftSessions::class)->assertSuccessful();

    expect($session->refresh())
        ->ends_at->toDateTimeString()->toBe('2026-12-21 10:00:19')
        ->seconds->toBe(19);
});

it('keeps a session open while its server still reports the player', function () {
    $this->travelTo('2026-12-21 10:30:00');
    $session = openSession(startsAt: '2026-12-21 09:00:00', lastSeenAt: '2026-12-21 10:21:00');

    $this->artisan(CloseStaleMinecraftSessions::class)->assertSuccessful();

    expect($session->refresh()->ends_at)->toBeNull();
});
