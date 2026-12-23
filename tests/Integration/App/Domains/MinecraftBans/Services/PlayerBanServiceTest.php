<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Models\GamePlayerBan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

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

it('notifies servers of a ban only after the surrounding transaction commits', function () {
    Event::fake([MinecraftUuidBanned::class]);

    DB::transaction(function () {
        app(PlayerBanService::class)->storeFromServerEvent(createBanRequest());

        Event::assertNotDispatched(MinecraftUuidBanned::class);
    });

    Event::assertDispatchedTimes(MinecraftUuidBanned::class, 1);
});

it('does not notify servers of a ban whose transaction rolls back', function () {
    Event::fake([MinecraftUuidBanned::class]);

    expect(fn () => DB::transaction(function () {
        app(PlayerBanService::class)->storeFromServerEvent(createBanRequest());

        throw new RuntimeException('Later step failed');
    }))->toThrow(RuntimeException::class);

    $this->assertDatabaseCount(GamePlayerBan::tableName(), 0);
    Event::assertNotDispatched(MinecraftUuidBanned::class);
});
