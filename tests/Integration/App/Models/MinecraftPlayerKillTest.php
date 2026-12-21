<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerKill;

it('relates a kill to its attacker and victim', function () {
    $attacker = MinecraftPlayer::factory()->create();
    $victim = MinecraftPlayer::factory()->create();
    $kill = MinecraftPlayerKill::factory()->create([
        'player_id' => $attacker->id,
        'victim_player_id' => $victim->id,
    ]);
    MinecraftPlayerKill::factory()->create([
        'player_id' => $victim->id,
        'victim_player_id' => $attacker->id,
    ]);

    expect($kill->player->is($attacker))->toBeTrue();
    expect($kill->victim->is($victim))->toBeTrue();
    expect($attacker->killsAsAttacker->modelKeys())->toBe([$kill->id]);
    expect($victim->killsAsVictim->modelKeys())->toBe([$kill->id]);
});

it('casts the kill time to a date', function () {
    $kill = MinecraftPlayerKill::factory()->create(['killed_at' => '2026-12-02 16:30:00']);

    expect($kill->refresh()->killed_at->toDateTimeString())->toBe('2026-12-02 16:30:00');
});
