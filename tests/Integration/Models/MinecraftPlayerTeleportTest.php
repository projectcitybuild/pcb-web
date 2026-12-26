<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerTeleport;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Sequence;

it('prunes teleports once they are 6 months old', function () {
    $this->travelTo('2026-12-24 02:00:00');
    $expired = MinecraftPlayerTeleport::factory()->create(['teleported_at' => '2026-06-24 02:00:00']);
    $retained = MinecraftPlayerTeleport::factory()->create(['teleported_at' => '2026-06-24 02:00:01']);

    $this->artisan('model:prune', ['--model' => [MinecraftPlayerTeleport::class]])->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($retained);
});

it('keeps only the newest 100 teleports of each player on each server', function () {
    $this->travelTo('2026-12-24 02:00:00');
    [$player, $otherPlayer] = MinecraftPlayer::factory()->count(2)->create();
    [$server, $otherServer] = Server::factory()->count(2)->create();
    $teleports = MinecraftPlayerTeleport::factory()
        ->count(102)
        ->sequence(fn (Sequence $sequence): array => ['teleported_at' => now()->subMinutes($sequence->index)])
        ->create(['player_id' => $player->id, 'server_id' => $server->id]);
    $oldButWithinLimit = [
        MinecraftPlayerTeleport::factory()->create([
            'player_id' => $player->id, 'server_id' => $otherServer->id, 'teleported_at' => now()->subDays(2),
        ]),
        MinecraftPlayerTeleport::factory()->create([
            'player_id' => $otherPlayer->id, 'server_id' => $server->id, 'teleported_at' => now()->subDays(2),
        ]),
    ];

    $this->artisan('model:prune', ['--model' => [MinecraftPlayerTeleport::class]])->assertSuccessful();

    expect(MinecraftPlayerTeleport::pluck('id')->all())->toEqualCanonicalizing([
        ...$teleports->take(100)->pluck('id'),
        ...array_column($oldButWithinLimit, 'id'),
    ]);
});
