<?php

use App\Domains\Instagram\InstagramAuth;
use App\Domains\Instagram\InstagramMediaFeed;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const INSTAGRAM_FEED_CACHE_KEY = 'instagram.cached-images.v3.v27.0.987654321';
const INSTAGRAM_MEDIA_URL = 'https://graph.instagram.com/v27.0/987654321/media*';

function configureInstagramFeed(): void
{
    config([
        'filesystems.default' => 'local',
        'services.instagram.user_id' => '987654321',
        'services.instagram.access_token' => 'instagram-test-token',
        'services.instagram.api_version' => 'v27.0',
    ]);
    Storage::fake('local');
}

/**
 * @return array<string, string>
 */
function instagramImagePost(string $postId, string $mediaUrl, string $timestamp = '2026-11-25T12:00:00+0000'): array
{
    return [
        'media_type' => 'IMAGE',
        'media_url' => $mediaUrl,
        'permalink' => 'https://www.instagram.com/p/'.$postId.'/',
        'timestamp' => $timestamp,
    ];
}

function storeCachedInstagramImage(string $postId): void
{
    Storage::disk('local')->put(
        'instagram-images/'.hash('sha256', 'https://www.instagram.com/p/'.$postId.'/').'.jpg',
        'cached-image',
    );
}

it('ignores posts whose image is not served over HTTPS from an Instagram or Facebook CDN', function (string $mediaUrl) {
    configureInstagramFeed();
    storeCachedInstagramImage('TRUSTED1');
    Http::fake([
        INSTAGRAM_MEDIA_URL => Http::response(['data' => [
            instagramImagePost('TRUSTED1', 'https://scontent.cdninstagram.com/trusted.jpg'),
            instagramImagePost('UNTRUSTED1', $mediaUrl),
        ]]),
    ]);

    app(InstagramMediaFeed::class)->refreshImages();

    expect(array_column(app(InstagramMediaFeed::class)->latestImages(), 'permalink'))
        ->toBe(['https://www.instagram.com/p/TRUSTED1/']);
    Http::assertSentCount(1);
})->with([
    'plain HTTP' => ['http://scontent.cdninstagram.com/image.jpg'],
    'lookalike host' => ['https://evilcdninstagram.com/image.jpg'],
    'CDN name in a subdomain of another host' => ['https://cdninstagram.com.attacker.test/image.jpg'],
    'credentials in the URL' => ['https://user:pass@scontent.cdninstagram.com/image.jpg'],
    'explicit port' => ['https://scontent.cdninstagram.com:8443/image.jpg'],
    'unrelated host' => ['https://example.com/image.jpg'],
]);

it('ignores posts whose permalink is not an Instagram post URL', function (string $permalink) {
    configureInstagramFeed();
    storeCachedInstagramImage('TRUSTED1');
    Http::fake([
        INSTAGRAM_MEDIA_URL => Http::response(['data' => [
            instagramImagePost('TRUSTED1', 'https://scontent.cdninstagram.com/trusted.jpg'),
            [...instagramImagePost('OTHER1', 'https://scontent.cdninstagram.com/other.jpg'), 'permalink' => $permalink],
        ]]),
    ]);

    app(InstagramMediaFeed::class)->refreshImages();

    expect(array_column(app(InstagramMediaFeed::class)->latestImages(), 'permalink'))
        ->toBe(['https://www.instagram.com/p/TRUSTED1/']);
})->with([
    'another host' => ['https://evil.example/p/OTHER1/'],
    'plain HTTP' => ['http://www.instagram.com/p/OTHER1/'],
    'javascript URL' => ['javascript:alert(1)'],
]);

it('lists a post repeated across pages once', function () {
    configureInstagramFeed();
    storeCachedInstagramImage('POST1');
    storeCachedInstagramImage('POST2');
    Http::fake([
        INSTAGRAM_MEDIA_URL => Http::sequence()
            ->push([
                'data' => [instagramImagePost('POST1', 'https://scontent.cdninstagram.com/1.jpg', '2026-11-25T12:00:00+0000')],
                'paging' => ['cursors' => ['after' => 'page-two'], 'next' => 'https://graph.instagram.com/next'],
            ])
            ->push(['data' => [
                instagramImagePost('POST1', 'https://scontent.cdninstagram.com/1.jpg', '2026-11-25T12:00:00+0000'),
                instagramImagePost('POST2', 'https://scontent.cdninstagram.com/2.jpg', '2026-11-24T12:00:00+0000'),
            ]]),
    ]);

    app(InstagramMediaFeed::class)->refreshImages();

    expect(array_column(app(InstagramMediaFeed::class)->latestImages(), 'permalink'))->toBe([
        'https://www.instagram.com/p/POST1/',
        'https://www.instagram.com/p/POST2/',
    ]);
});

it('stops paging and keeps the previous feed when Instagram repeats a pagination cursor', function () {
    configureInstagramFeed();
    $snapshot = ['refreshedAt' => '2026-11-25T12:00:00+00:00', 'posts' => []];
    Cache::forever(INSTAGRAM_FEED_CACHE_KEY, $snapshot);
    Http::fake([
        INSTAGRAM_MEDIA_URL => Http::response([
            'data' => [],
            'paging' => ['cursors' => ['after' => 'same-cursor'], 'next' => 'https://graph.instagram.com/next'],
        ]),
    ]);

    expect(fn () => app(InstagramMediaFeed::class)->refreshImages())
        ->toThrow(UnexpectedValueException::class, 'repeated pagination cursor');

    Http::assertSentCount(2);
    expect(Cache::get(INSTAGRAM_FEED_CACHE_KEY))->toBe($snapshot);
});

it('keeps the previous feed when an image download fails', function (Closure $imageResponse, string $message) {
    configureInstagramFeed();
    $snapshot = ['refreshedAt' => '2026-11-25T12:00:00+00:00', 'posts' => []];
    Cache::forever(INSTAGRAM_FEED_CACHE_KEY, $snapshot);
    Http::fake([
        INSTAGRAM_MEDIA_URL => Http::response(['data' => [
            instagramImagePost('BROKEN1', 'https://scontent.cdninstagram.com/broken.jpg'),
        ]]),
        'https://scontent.cdninstagram.com/broken.jpg' => $imageResponse(),
    ]);

    expect(fn () => app(InstagramMediaFeed::class)->refreshImages())
        ->toThrow(UnexpectedValueException::class, $message);

    expect(Cache::get(INSTAGRAM_FEED_CACHE_KEY))->toBe($snapshot);
    Storage::disk('local')->assertDirectoryEmpty('instagram-images');
})->with([
    'error status' => [fn () => Http::response('Not found', 404, ['Content-Type' => 'image/jpeg']), 'Instagram image download failed.'],
    'declared size over the limit' => [
        fn () => Http::response("\xFF\xD8\xFF", 200, ['Content-Type' => 'image/jpeg', 'Content-Length' => '10485761']),
        'Instagram image exceeds the size limit.',
    ],
    'connection failure' => [fn () => Http::failedConnection(), 'Instagram image download failed.'],
]);

it('keeps the cached access token when Instagram returns an unusable refresh response', function (array $body) {
    configureInstagramFeed();
    Http::fake([
        'https://graph.instagram.com/refresh_access_token*' => Http::response($body),
    ]);

    expect(fn () => app(InstagramAuth::class)->refreshAccessToken())
        ->toThrow(UnexpectedValueException::class, 'Instagram returned an invalid access token refresh response.');

    expect(Cache::has('instagram.access-token.987654321'))->toBeFalse();
})->with([
    'missing token' => [['expires_in' => 5184000]],
    'empty token' => [['access_token' => '', 'expires_in' => 5184000]],
    'missing expiry' => [['access_token' => 'new-token']],
    'non-positive expiry' => [['access_token' => 'new-token', 'expires_in' => 0]],
]);

it('returns not found for an image key that is not in the cached feed', function () {
    configureInstagramFeed();
    Cache::forever(INSTAGRAM_FEED_CACHE_KEY, ['refreshedAt' => '2026-11-25T12:00:00+00:00', 'posts' => []]);

    $this->get(route(RoutesWebFront::FRONT_INSTAGRAM_IMAGE, ['imageKey' => hash('sha256', 'unknown')]))
        ->assertNotFound();

    Http::assertNothingSent();
});

it('returns not found when a carousel image fetched on first request is not a valid JPEG', function () {
    configureInstagramFeed();
    $permalink = 'https://www.instagram.com/p/CAROUSEL1/';
    $imageKey = hash('sha256', $permalink.'#1');
    Cache::forever(INSTAGRAM_FEED_CACHE_KEY, ['refreshedAt' => '2026-11-25T12:00:00+00:00', 'posts' => [[
        'permalink' => $permalink,
        'images' => [[
            'imageUrl' => 'https://scontent.cdninstagram.com/second.jpg',
            'imageKey' => $imageKey,
            'altText' => 'Second photo',
        ]],
    ]]]);
    Http::fake([
        'https://scontent.cdninstagram.com/second.jpg' => Http::response('not a jpeg', 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $this->get(route(RoutesWebFront::FRONT_INSTAGRAM_IMAGE, ['imageKey' => $imageKey]))
        ->assertNotFound();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://scontent.cdninstagram.com/second.jpg');
    Storage::disk('local')->assertMissing('instagram-images/'.$imageKey.'.jpg');
});

it('refuses to clear the cache when the feed is not configured', function () {
    config(['services.instagram.user_id' => null]);

    expect(fn () => $this->artisan('instagram:cache:clear')->run())
        ->toThrow(UnexpectedValueException::class, 'Instagram media feed cache cannot be cleared because the feed is not configured.');
});
