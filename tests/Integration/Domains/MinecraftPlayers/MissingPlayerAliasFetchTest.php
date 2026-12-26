<?php

use App\Core\Domains\MinecraftUUID\UseCases\LookupMinecraftUUID;
use App\Domains\MinecraftPlayers\Jobs\FetchPlayerAliasJob;
use App\Models\MinecraftPlayer;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const PLAYERDB_LOOKUP_URL = 'https://playerdb.co/api/player/minecraft/069a79f444e94726a5befca90e38aaf5';

it('queues an alias lookup for a new player without an alias', function (?string $alias) {
    Queue::fake([FetchPlayerAliasJob::class]);

    $player = MinecraftPlayer::factory()->create(['alias' => $alias]);

    Queue::assertPushed(FetchPlayerAliasJob::class, fn (FetchPlayerAliasJob $job): bool => $job->player->is($player));
})->with([
    'null alias' => [null],
    'empty alias' => [''],
]);

it('does not queue an alias lookup for a new player with an alias', function () {
    Queue::fake([FetchPlayerAliasJob::class]);

    MinecraftPlayer::factory()->create(['alias' => 'foo_bar']);

    Queue::assertNotPushed(FetchPlayerAliasJob::class);
});

describe('job', function () {
    it('stores the username that PlayerDB returns for the player UUID', function () {
        Queue::fake([FetchPlayerAliasJob::class]);
        $player = MinecraftPlayer::factory()->create([
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => '',
        ]);
        Http::fake([
            PLAYERDB_LOOKUP_URL => Http::response([
                'success' => true,
                'data' => ['player' => [
                    'username' => 'Notch',
                    'id' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
                ]],
            ]),
        ]);

        (new FetchPlayerAliasJob($player))->handle(app(LookupMinecraftUUID::class));

        expect($player->refresh()->alias)->toBe('Notch');
        Http::assertSent(fn (Request $request): bool => $request->url() === PLAYERDB_LOOKUP_URL
            && $request->hasHeader('User-Agent', config('app.url')));
    });

    it('leaves the alias empty when PlayerDB cannot find the player', function () {
        Queue::fake([FetchPlayerAliasJob::class]);
        $player = MinecraftPlayer::factory()->create([
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => '',
        ]);
        Http::fake([
            PLAYERDB_LOOKUP_URL => Http::response(['success' => false, 'code' => 'minecraft.invalid_username'], 400),
        ]);

        (new FetchPlayerAliasJob($player))->handle(app(LookupMinecraftUUID::class));

        expect($player->refresh()->alias)->toBe('');
    });

    it('leaves the alias empty when PlayerDB returns an unexpected body', function (string|array $body) {
        Queue::fake([FetchPlayerAliasJob::class]);
        $player = MinecraftPlayer::factory()->create([
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => '',
        ]);
        Http::fake([
            PLAYERDB_LOOKUP_URL => Http::response($body, 502),
        ]);

        (new FetchPlayerAliasJob($player))->handle(app(LookupMinecraftUUID::class));

        expect($player->refresh()->alias)->toBe('');
    })->with([
        'HTML error page' => ['<html>Bad gateway</html>'],
        'success without a player' => [['success' => true, 'data' => []]],
    ]);

    it('leaves the alias empty when PlayerDB returns an empty username', function () {
        Queue::fake([FetchPlayerAliasJob::class]);
        $player = MinecraftPlayer::factory()->create([
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => '',
        ]);
        Http::fake([
            PLAYERDB_LOOKUP_URL => Http::response([
                'success' => true,
                'data' => ['player' => ['username' => '', 'id' => '069a79f444e94726a5befca90e38aaf5']],
            ]),
        ]);

        (new FetchPlayerAliasJob($player))->handle(app(LookupMinecraftUUID::class));

        expect($player->refresh()->alias)->toBe('');
    });

    it('reuses a recent lookup of the same UUID instead of calling PlayerDB again', function () {
        Queue::fake([FetchPlayerAliasJob::class]);
        $this->freezeTime();
        $player = MinecraftPlayer::factory()->create([
            'uuid' => '069a79f444e94726a5befca90e38aaf5',
            'alias' => '',
        ]);
        Http::fake([
            PLAYERDB_LOOKUP_URL => Http::sequence()
                ->push(['success' => true, 'data' => ['player' => ['username' => 'Notch', 'id' => '069a79f444e94726a5befca90e38aaf5']]])
                ->push(['success' => true, 'data' => ['player' => ['username' => 'Renamed', 'id' => '069a79f444e94726a5befca90e38aaf5']]]),
        ]);
        $lookup = app(LookupMinecraftUUID::class);

        (new FetchPlayerAliasJob($player))->handle($lookup);
        $this->travel(4)->minutes();
        (new FetchPlayerAliasJob($player))->handle($lookup);

        Http::assertSentCount(1);

        $this->travel(2)->minutes();
        (new FetchPlayerAliasJob($player))->handle($lookup);

        Http::assertSentCount(2);
        expect($player->refresh()->alias)->toBe('Renamed');
    });
});
