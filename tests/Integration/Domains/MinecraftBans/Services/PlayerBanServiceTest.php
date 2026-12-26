<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Models\GamePlayerBan;
use App\Models\MinecraftServerEvent;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;

function createBanRequest(): CreatePlayerBan
{
    return new CreatePlayerBan(
        bannedUuid: MinecraftUUID::random(),
        bannedAlias: 'Griefer',
        bannerUuid: null,
        bannerAlias: null,
        reason: 'Griefing',
    );
}

it('tells servers about a new ban', function () {
    ServerToken::factory()->create();
    $request = createBanRequest();

    app(PlayerBanService::class)->storeFromServerEvent($request);

    expect(MinecraftServerEvent::sole())
        ->type->toBe(ServerEventType::PLAYER_CHANGED)
        ->key->toBe($request->bannedUuid->trimmed());
});

it('does not notify servers of a ban whose transaction rolls back', function () {
    ServerToken::factory()->create();

    expect(fn () => DB::transaction(function () {
        app(PlayerBanService::class)->storeFromServerEvent(createBanRequest());

        throw new RuntimeException('Later step failed');
    }))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    $this->assertDatabaseCount(MinecraftServerEvent::tableName(), 0);
});
