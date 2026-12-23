<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use App\Models\PlayerWarning;
use Illuminate\Support\Facades\Queue;

it('defaults connection alerts to disabled and persists changes', function () {
    $player = MinecraftPlayer::factory()->create();

    expect($player->connection_flagged)->toBeFalse();

    $player->update(['connection_flagged' => true]);

    expect($player->refresh()->connection_flagged)->toBeTrue();
});

it('creates a player with the trimmed uuid when none exists', function () {
    $uuid = new MinecraftUUID('0123456789abcdef0123456789abcdef');

    $player = MinecraftPlayer::firstOrCreate($uuid, 'NewPlayer');

    expect($player->uuid)->toBe('0123456789abcdef0123456789abcdef');
    expect($player->alias)->toBe('NewPlayer');
    expect($player->connection_flagged)->toBeFalse();
    $this->assertModelExists($player);
});

it('fetches the alias of a player created without one', function () {
    Queue::fake();

    $player = MinecraftPlayer::firstOrCreate(new MinecraftUUID('0123456789abcdef0123456789abcdef'));

    expect($player->alias)->toBeNull();
    Queue::assertPushed(FetchPlayerAliasJob::class);
});

it('returns the existing player and updates a changed alias', function () {
    $existing = MinecraftPlayer::factory()->create([
        'uuid' => '0123456789abcdef0123456789abcdef',
        'alias' => 'OldName',
    ]);

    $player = MinecraftPlayer::firstOrCreate(new MinecraftUUID('01234567-89ab-cdef-0123-456789abcdef'), 'NewName');

    expect($player->is($existing))->toBeTrue();
    expect($existing->refresh()->alias)->toBe('NewName');
    expect(MinecraftPlayer::count())->toBe(1);
});

it('keeps the known alias of an existing player when no alias is given', function (?string $alias) {
    $existing = MinecraftPlayer::factory()->create([
        'uuid' => '0123456789abcdef0123456789abcdef',
        'alias' => 'KnownName',
    ]);

    MinecraftPlayer::firstOrCreate(new MinecraftUUID('0123456789abcdef0123456789abcdef'), $alias);

    expect($existing->refresh()->alias)->toBe('KnownName');
})->with([
    'null' => [null],
    'empty string' => [''],
]);

it('finds a player by uuid in either format', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '0123456789abcdef0123456789abcdef']);
    MinecraftPlayer::factory()->create();

    expect(MinecraftPlayer::whereUuid(new MinecraftUUID('01234567-89ab-cdef-0123-456789abcdef'))->sole()->is($player))
        ->toBeTrue();
});

it('relates only records belonging to the player through their foreign key', function (string $relation, Closure $createFor) {
    $player = MinecraftPlayer::factory()->create();
    $ownRecord = $createFor($player);
    $createFor(MinecraftPlayer::factory()->create());

    expect($player->{$relation}()->pluck('id')->all())->toBe([$ownRecord->id]);
})->with([
    'bans' => ['gamePlayerBans', fn (MinecraftPlayer $player) => GamePlayerBan::factory()->bannedPlayer($player)->create()],
    'warnings' => ['warnings', fn (MinecraftPlayer $player) => PlayerWarning::factory()->warnedPlayer($player)->create()],
    'ips' => ['ips', fn (MinecraftPlayer $player) => MinecraftPlayerIp::factory()->create(['player_id' => $player->id])],
    'homes' => ['homes', fn (MinecraftPlayer $player) => MinecraftHome::factory()->create(['player_id' => $player->id])],
]);

it('relates an ip record back to its player', function () {
    $player = MinecraftPlayer::factory()->create();
    $ip = MinecraftPlayerIp::factory()->create(['player_id' => $player->id]);

    expect($ip->player->is($player))->toBeTrue();
});

it('finds ban appeals made against any of the player\'s bans', function () {
    $player = MinecraftPlayer::factory()->create();
    $firstBan = GamePlayerBan::factory()->bannedPlayer($player)->create();
    $secondBan = GamePlayerBan::factory()->bannedPlayer($player)->create();
    $otherBan = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->create())->create();
    $firstAppeal = BanAppeal::factory()->create(['game_ban_id' => $firstBan->id]);
    $secondAppeal = BanAppeal::factory()->create(['game_ban_id' => $secondBan->id]);
    BanAppeal::factory()->create(['game_ban_id' => $otherBan->id]);
    BanAppeal::factory()->create(['game_ban_id' => null]);

    expect($player->banAppeals()->orderBy('id')->pluck('id')->all())->toBe([$firstAppeal->id, $secondAppeal->id]);
});
