<?php

use App\Http\Routes\RoutesWebFront;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Vite;

test('contact page renders page-specific canonical and social metadata', function () {
    $contactUrl = route(RoutesWebFront::FRONT_CONTACT);

    $this->get($contactUrl.'?utm_source=share')
        ->assertOk()
        ->assertSee('<title>Contact Us - Project City Build</title>', false)
        ->assertSee('<meta name="description" content="Contact the Project City Build administration team with general inquiries and questions about our Minecraft server and community.">', false)
        ->assertSee('<link rel="canonical" href="'.$contactUrl.'">', false)
        ->assertSee('<meta property="og:url" content="'.$contactUrl.'">', false)
        ->assertSee('<meta property="og:title" content="Contact Us">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta property="og:image" content="'.url(Vite::asset('resources/images/hero.webp')).'">', false)
        ->assertSee('<meta name="twitter:image" content="'.url(Vite::asset('resources/images/hero.webp')).'">', false);
});

test('donation page renders its own metadata description', function () {
    $this->get(route(RoutesWebFront::FRONT_DONATE))
        ->assertOk()
        ->assertSee('<title>Donate - Project City Build</title>', false)
        ->assertSee('<meta name="description" content="Support Project City Build and help cover the costs of running our Minecraft servers and community website.">', false)
        ->assertSee('<meta property="og:description" content="Support Project City Build and help cover the costs of running our Minecraft servers and community website.">', false)
        ->assertSeeText('/tp');
});

test('metadata is only escaped once', function () {
    $this->get(route(RoutesWebFront::FRONT_HOME))
        ->assertOk()
        ->assertSee('<title>Project City Build - Creative Minecraft Community</title>', false)
        ->assertSee('one of the world&#039;s longest-running', false)
        ->assertDontSee('&amp;#039;', false);
});

test('home page describes the organisation with valid structured data', function () {
    $html = $this->get(route(RoutesWebFront::FRONT_HOME))->assertOk()->getContent();

    expect(preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches))->toBe(1);

    $structuredData = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);

    expect($structuredData['@context'])->toBe('https://schema.org')
        ->and(array_column($structuredData['@graph'], '@type'))->toBe(['Organization', 'WebSite'])
        ->and($structuredData['@graph'][0]['logo'])->toStartWith('http');
});

test('profile metadata is specific to the player and safely escaped', function () {
    $player = MinecraftPlayer::factory()->create(['alias' => '"><b>Bob']);

    $this->get(route(RoutesWebFront::FRONT_PROFILE_SHOW, $player->uuid))
        ->assertOk()
        ->assertSee('<title>&quot;&gt;&lt;b&gt;Bob - Project City Build</title>', false)
        ->assertDontSee('"><b>Bob', false)
        ->assertSee('<meta property="og:type" content="profile">', false)
        ->assertSee('<meta property="og:image" content="https://minotar.net/helm/'.$player->uuid.'/300.png">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false);
});

test('leaderboard canonical url keeps the stat but drops other parameters', function (array $query, array $canonicalQuery) {
    $this->get(route(RoutesWebFront::FRONT_LEADERBOARDS, $query))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route(RoutesWebFront::FRONT_LEADERBOARDS, $canonicalQuery).'">', false);
})->with([
    'default stat' => [['stat' => 'playtime', 'period' => 'month', 'utm_source' => 'share'], []],
    'other stat' => [['stat' => 'blocks_placed', 'utm_source' => 'share'], ['stat' => 'blocks_placed']],
]);

test('individual ban pages are not indexed', function () {
    $this->get(route(RoutesWebFront::FRONT_BANS_DETAILS, GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create()))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex">', false);
});

test('error pages are described and not indexed', function () {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('<title>Page not found - Project City Build</title>', false)
        ->assertSee('<meta name="description" content="You may have mistyped the address or the page may have moved.">', false)
        ->assertSee('<meta name="robots" content="noindex">', false);
});
