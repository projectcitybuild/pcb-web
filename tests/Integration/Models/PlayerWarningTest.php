<?php

namespace Tests\Integration\Models;

use App\Models\MinecraftPlayer;
use App\Models\PlayerWarning;
use Illuminate\Support\Facades\Http;

it('names the activity subject by alias, or by player id without an alias', function () {
    Http::fake(['playerdb.co/*' => Http::response(['success' => false])]);
    $named = PlayerWarning::factory()
        ->warnedPlayer(MinecraftPlayer::factory()->state(['alias' => 'Rulebreaker']))
        ->warnedBy(MinecraftPlayer::factory())
        ->create();
    $unnamedPlayer = MinecraftPlayer::factory()->create(['alias' => null]);
    $unnamed = PlayerWarning::factory()->warnedPlayer($unnamedPlayer)->warnedBy(MinecraftPlayer::factory())->create();

    expect($named->getActivitySubjectName())->toBe('Warning for Rulebreaker')
        ->and($unnamed->getActivitySubjectName())->toBe("Warning for {$unnamedPlayer->id} player id");
});
