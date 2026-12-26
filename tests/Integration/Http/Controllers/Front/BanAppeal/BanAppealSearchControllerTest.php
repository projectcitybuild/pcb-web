<?php

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Collection;

it('lists only active bans, newest first', function () {
    $olderBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['created_at' => '2025-01-01 00:00:00']);
    $newerBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create(['created_at' => '2025-02-01 00:00:00']);
    GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->inactive()
        ->create();

    $this->get(route(RoutesWebFront::FRONT_APPEAL_SEARCH))
        ->assertOk()
        ->assertViewHas('bans', fn ($bans): bool => collect($bans->items())->pluck('id')->all() === [$newerBan->id, $olderBan->id])
        ->assertViewHas('active_bans', fn (Collection $activeBans): bool => $activeBans->isEmpty())
        ->assertDontSeeText('Your Active Bans');
});

it('filters bans by the banned player alias', function () {
    $matchingBan = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory()->create(['alias' => 'SearchTarget']))
        ->create();
    GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory()->create(['alias' => 'SomeoneElse']))
        ->create();

    $this->get(route(RoutesWebFront::FRONT_APPEAL_SEARCH, ['query' => 'arch']))
        ->assertOk()
        ->assertViewHas('query', 'arch')
        ->assertViewHas('bans', fn ($bans): bool => collect($bans->items())->pluck('id')->all() === [$matchingBan->id]);
});

it('shows a signed-in account its own active bans', function () {
    $account = Account::factory()->create();
    $ownPlayer = MinecraftPlayer::factory()->for($account)->create(['alias' => 'OwnAlias']);
    $activeBan = GamePlayerBan::factory()->bannedPlayer($ownPlayer)->create();
    GamePlayerBan::factory()->bannedPlayer($ownPlayer)->inactive()->create();
    GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_APPEAL_SEARCH))
        ->assertOk()
        ->assertSeeText('Your Active Bans')
        ->assertViewHas('active_bans', fn (Collection $activeBans): bool => $activeBans->pluck('id')->all() === [$activeBan->id]);
});

it('tells a signed-in account without active bans that none were found', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_APPEAL_SEARCH))
        ->assertOk()
        ->assertSeeText('No active bans were found for your linked Minecraft accounts.');
});

it('forbids searches that fill the honeypot field', function () {
    $this->get(route(RoutesWebFront::FRONT_APPEAL_SEARCH, ['name' => 'bot']))
        ->assertForbidden();
});
