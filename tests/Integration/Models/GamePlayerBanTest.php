<?php

namespace Tests\Integration\Models;

use App\Domains\MinecraftBans\Data\UnbanType;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->travelTo('2026-03-10 12:00:00');
});

describe('unban accessors', function () {
    it('treats a passed expiry as an expired unban before the expiry job runs', function () {
        $ban = GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory())
            ->create(['expires_at' => '2026-03-09 08:00:00', 'unbanned_at' => null]);

        expect($ban->unbanned_at->toDateTimeString())->toBe('2026-03-09 08:00:00')
            ->and($ban->unban_type)->toBe(UnbanType::EXPIRED)
            ->and($ban->isActive())->toBeFalse()
            ->and($ban->isTemporaryBan())->toBeTrue();
    });

    it('prefers a manually assigned unban date and type over the expiry', function () {
        $ban = GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory())
            ->create([
                'expires_at' => '2026-03-09 08:00:00',
                'unbanned_at' => '2026-03-05 10:00:00',
                'unban_type' => UnbanType::MANUAL->value,
            ]);

        expect($ban->unbanned_at->toDateTimeString())->toBe('2026-03-05 10:00:00')
            ->and($ban->unban_type)->toBe(UnbanType::MANUAL);
    });

    it('reports a temporary ban that has not expired as active', function () {
        $ban = GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory())
            ->create(['expires_at' => '2026-03-11 08:00:00', 'unbanned_at' => null]);

        expect($ban->unbanned_at)->toBeNull()
            ->and($ban->unban_type)->toBeNull()
            ->and($ban->isActive())->toBeTrue();
    });

    it('reports a permanent ban as active and not temporary', function () {
        $ban = GamePlayerBan::factory()
            ->bannedPlayer(MinecraftPlayer::factory())
            ->create(['expires_at' => null, 'unbanned_at' => null]);

        expect($ban->isActive())->toBeTrue()
            ->and($ban->isTemporaryBan())->toBeFalse();
    });
});

it('scopes active bans to those not unbanned and not yet expired', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $player = MinecraftPlayer::factory()->create();
    $permanent = GamePlayerBan::factory()->bannedPlayer($player)->create(['expires_at' => null]);
    $laterToday = GamePlayerBan::factory()->bannedPlayer($player)->create(['expires_at' => '2026-03-10 18:00:00']);
    GamePlayerBan::factory()->bannedPlayer($player)->create(['expires_at' => '2026-03-10 09:00:00']);
    GamePlayerBan::factory()->bannedPlayer($player)->create(['expires_at' => '2026-03-10 12:00:00']);
    GamePlayerBan::factory()->bannedPlayer($player)->inactive()->create(['expires_at' => null]);
    GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create(['expires_at' => null]);

    $activeIds = GamePlayerBan::whereBannedPlayer($player)->active()->pluck('id')->sort()->values()->all();

    expect($activeIds)->toBe([$permanent->id, $laterToday->id]);
});

describe('display helpers', function () {
    it('names the banner, falling back for console bans and players without an alias', function (?string $bannerAlias, bool $hasBanner, string $expected) {
        Http::fake(['playerdb.co/*' => Http::response(['success' => false])]);
        $factory = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory());
        $factory = $hasBanner
            ? $factory->bannedBy(MinecraftPlayer::factory()->state(['alias' => $bannerAlias]))
            : $factory->bannedByConsole();

        expect($factory->create()->getBannerName())->toBe($expected);
    })->with([
        'player with alias' => ['Moderator', true, 'Moderator'],
        'player without alias' => [null, true, 'No Alias'],
        'console' => [null, false, 'System'],
    ]);

    it('detects when the banned player changed name since the ban', function () {
        $player = MinecraftPlayer::factory()->create(['alias' => 'NewName']);
        $renamed = GamePlayerBan::factory()->bannedPlayer($player)->create(['banned_alias_at_time' => 'OldName']);
        $unchanged = GamePlayerBan::factory()->bannedPlayer($player)->inactive()->create(['banned_alias_at_time' => 'NewName']);

        expect($renamed->hasNameChangedSinceBan())->toBeTrue()
            ->and($unchanged->hasNameChangedSinceBan())->toBeFalse();
    });

    it('names the activity subject by alias, or by player id without an alias', function () {
        Http::fake(['playerdb.co/*' => Http::response(['success' => false])]);
        $named = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory()->state(['alias' => 'Griefer']))->create();
        $unnamedPlayer = MinecraftPlayer::factory()->create(['alias' => null]);
        $unnamed = GamePlayerBan::factory()->bannedPlayer($unnamedPlayer)->create();

        expect($named->getActivitySubjectName())->toBe('Ban for Griefer')
            ->and($unnamed->getActivitySubjectName())->toBe("Ban for {$unnamedPlayer->id} player id");
    });
});
