<?php

use App\Domains\Bans\Data\UnbanType;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

it('expires due active bans without changing future, permanent or manually ended bans', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $expiredBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['expires_at' => '2026-12-07 09:00:00', 'unbanned_at' => null]);
    $futureBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['expires_at' => '2026-12-09 09:00:00', 'unbanned_at' => null]);
    $permanentBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['expires_at' => null, 'unbanned_at' => null]);
    $manuallyUnbannedBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create([
            'expires_at' => '2026-12-07 09:00:00',
            'unbanned_at' => '2026-12-01 10:00:00',
            'unban_type' => UnbanType::MANUAL->value,
        ]);

    $this->artisan('bans:expire')->assertSuccessful();

    $this->assertDatabaseHas(GamePlayerBan::tableName(), [
        'id' => $expiredBan->id,
        'unbanned_at' => '2026-12-08 14:00:00',
        'unban_type' => UnbanType::EXPIRED->value,
    ]);
    $this->assertDatabaseHas(GamePlayerBan::tableName(), ['id' => $futureBan->id, 'unbanned_at' => null, 'unban_type' => null]);
    $this->assertDatabaseHas(GamePlayerBan::tableName(), ['id' => $permanentBan->id, 'unbanned_at' => null, 'unban_type' => null]);
    $this->assertDatabaseHas(GamePlayerBan::tableName(), [
        'id' => $manuallyUnbannedBan->id,
        'unbanned_at' => '2026-12-01 10:00:00',
        'unban_type' => UnbanType::MANUAL->value,
    ]);
});

it('expires a ban at its expiry time rather than at the start of that day', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $endedEarlierToday = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['expires_at' => '2026-12-08 13:59:59', 'unbanned_at' => null]);
    $endsLaterToday = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['expires_at' => '2026-12-08 23:00:00', 'unbanned_at' => null]);

    $this->artisan('bans:expire')->assertSuccessful();

    expect($endedEarlierToday->fresh()->unban_type)->toBe(UnbanType::EXPIRED)
        ->and($endsLaterToday->fresh()->unbanned_at)->toBeNull();
});
