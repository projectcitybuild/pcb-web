<?php

use App\Http\Filters\LikeFilter;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Pipeline;

function runLikeFilterPipeline(string $modelClass, LikeFilter $filter): array
{
    return Pipeline::send($modelClass::query())
        ->through([$filter])
        ->thenReturn()
        ->orderBy('id')
        ->pluck('id')
        ->all();
}

it('keeps records whose column contains the value anywhere', function () {
    $prefix = MinecraftPlayer::factory()->create(['alias' => 'BuilderBob']);
    $suffix = MinecraftPlayer::factory()->create(['alias' => 'MasterBuilder']);
    MinecraftPlayer::factory()->create(['alias' => 'Miner']);

    expect(runLikeFilterPipeline(MinecraftPlayer::class, new LikeFilter('alias', 'Builder')))
        ->toBe([$prefix->id, $suffix->id]);
});

it('leaves the query unfiltered when no value is given', function (?string $value) {
    $first = MinecraftPlayer::factory()->create(['alias' => 'First']);
    $second = MinecraftPlayer::factory()->create(['alias' => 'Second']);

    expect(runLikeFilterPipeline(MinecraftPlayer::class, new LikeFilter('alias', $value)))
        ->toBe([$first->id, $second->id]);
})->with([
    'null' => [null],
    'empty string' => [''],
]);

it('matches the column on a related model when a relationship is given', function () {
    $matchingPlayer = MinecraftPlayer::factory()->create(['alias' => 'Griefer']);
    $otherPlayer = MinecraftPlayer::factory()->create(['alias' => 'Builder']);
    $matchingBan = GamePlayerBan::factory()->bannedPlayer($matchingPlayer)->create();
    GamePlayerBan::factory()->bannedPlayer($otherPlayer)->create();

    expect(runLikeFilterPipeline(GamePlayerBan::class, new LikeFilter('alias', 'rief', relationship: 'bannedPlayer')))
        ->toBe([$matchingBan->id]);
});
