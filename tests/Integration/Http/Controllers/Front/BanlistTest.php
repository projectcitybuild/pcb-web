<?php

namespace Tests\Integration\Http\Controllers\Front;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

it('shows active bans on the list', function () {
    $ban = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory()->for(Account::factory()))
        ->bannedBy(MinecraftPlayer::factory()->for(Account::factory()))
        ->create();

    $this->get(route(RoutesWebFront::FRONT_BANLIST))
        ->assertOk()
        ->assertSee($ban->reason);
});

it('hides lifted and expired bans from the list', function () {
    $this->travelTo('2026-03-10 12:00:00');
    $player = MinecraftPlayer::factory()->for(Account::factory())->create();
    GamePlayerBan::factory()->bannedPlayer($player)->inactive()->create(['reason' => 'Lifted ban']);
    GamePlayerBan::factory()->bannedPlayer($player)->create(['reason' => 'Expired ban', 'expires_at' => '2026-03-09 08:00:00']);
    GamePlayerBan::factory()->bannedPlayer($player)->create(['reason' => 'Active ban', 'expires_at' => null]);

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.reason', 'Active ban');
});

it('escapes player names and reasons on the list and details pages', function () {
    $player = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => '<script>alert("alias")</script>']);
    $ban = GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->create([
            'banned_alias_at_time' => '<script>alert("alias")</script>',
            'reason' => '<img src=x onerror=alert(1)>',
        ]);

    foreach ([route(RoutesWebFront::FRONT_BANLIST), route(RoutesWebFront::FRONT_BANS_DETAILS, $ban)] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('<script>alert("alias")</script>', false);
    }
});

it('shows the details of a ban', function () {
    $player = MinecraftPlayer::factory()->for(Account::factory())->create(['alias' => 'Griefer']);
    $banner = MinecraftPlayer::factory()->for(Account::factory())->create(['alias' => 'Moderator']);
    $ban = GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->bannedBy($banner)
        ->create([
            'banned_alias_at_time' => 'Griefer',
            'reason' => 'Griefing spawn',
            'created_at' => '2026-03-01 12:00:00',
            'expires_at' => null,
        ]);

    $this->get(route(RoutesWebFront::FRONT_BANS_DETAILS, $ban))
        ->assertOk()
        ->assertSeeInOrder(['Griefer', $player->uuid, 'Griefing spawn', '1 Mar 2026 12:00', 'Never (permanent ban)', 'Moderator']);
});

it('returns 404 for the details of an unknown ban', function () {
    $this->get(route(RoutesWebFront::FRONT_BANS_DETAILS, 999))->assertNotFound();
});

it('searches active bans by player name and partial UUID', function () {
    $player = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create([
            'alias' => 'Player',
            'uuid' => '12345678-1234-1234-1234-123456789abc',
        ]);
    $ban = GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->create(['reason' => 'Searchable ban']);

    $this->get(route(RoutesWebFront::FRONT_BANLIST, ['query' => 'Player']))
        ->assertOk()
        ->assertSee($ban->reason);

    $this->get(route(RoutesWebFront::FRONT_BANLIST, ['query' => '12345678']))
        ->assertOk()
        ->assertSee($ban->reason);
});

it('returns paginated ban data for live searches', function () {
    $player = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create([
            'alias' => 'Player',
            'uuid' => '12345678-1234-1234-1234-123456789abc',
        ]);
    GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->create(['reason' => 'Searchable ban']);

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['query' => '12345678']))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Player')
        ->assertJsonPath('data.0.uuid', '12345678-1234-1234-1234-123456789abc')
        ->assertJsonMissingPath('data.0.additional_info');
});

it('sorts active bans by player name in the requested direction', function () {
    $zulu = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'Zulu']);
    $alpha = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'Alpha']);
    GamePlayerBan::factory()->bannedPlayer($zulu)->create();
    GamePlayerBan::factory()->bannedPlayer($alpha)->create();

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['sort' => 'name', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Alpha')
        ->assertJsonPath('data.1.name', 'Zulu');

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['sort' => 'name', 'direction' => 'desc']))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Zulu')
        ->assertJsonPath('data.1.name', 'Alpha');
});

it('keeps the requested sort when filtering active bans', function () {
    $zulu = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'Filtered Zulu']);
    $alpha = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'Filtered Alpha']);
    $unmatched = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create(['alias' => 'Unmatched']);
    GamePlayerBan::factory()->bannedPlayer($zulu)->create();
    GamePlayerBan::factory()->bannedPlayer($alpha)->create();
    GamePlayerBan::factory()->bannedPlayer($unmatched)->create();

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, [
        'query' => 'Filtered',
        'sort' => 'name',
        'direction' => 'asc',
    ]))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.name', 'Filtered Alpha')
        ->assertJsonPath('data.1.name', 'Filtered Zulu');
});

it('sorts active bans by reason and ban date on the server', function () {
    $player = MinecraftPlayer::factory()
        ->for(Account::factory())
        ->create();
    GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->create(['reason' => 'Zebra', 'created_at' => now()]);
    GamePlayerBan::factory()
        ->bannedPlayer($player)
        ->create(['reason' => 'Apple', 'created_at' => now()->subDay()]);

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['sort' => 'reason', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.reason', 'Apple')
        ->assertJsonPath('data.1.reason', 'Zebra');

    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['sort' => 'created_at', 'direction' => 'asc']))
        ->assertOk()
        ->assertJsonPath('data.0.reason', 'Apple')
        ->assertJsonPath('data.1.reason', 'Zebra');
});

it('rejects unsupported ban sort columns and directions', function () {
    $this->getJson(route(RoutesWebFront::FRONT_BANLIST, ['sort' => 'banned_player_id', 'direction' => 'asc; drop table bans']))
        ->assertInvalid([
            'sort' => 'The selected sort is invalid.',
            'direction' => 'The selected direction is invalid.',
        ]);
});
