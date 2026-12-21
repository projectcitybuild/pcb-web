<?php

use App\Models\CommandAudit;
use App\Models\MinecraftPlayer;

it('relates an audit to the player who ran the command', function () {
    $player = MinecraftPlayer::factory()->create();
    $audit = CommandAudit::create([
        'command' => '/op Notch',
        'actor' => 'console',
        'player_id' => $player->id,
        'ip' => '127.0.0.1',
        'created_at' => '2026-12-21 10:00:00',
    ]);

    expect($audit->player->is($player))->toBeTrue()
        ->and($audit->id)->toBeUuid();
});
