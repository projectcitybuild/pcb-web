<?php

use App\Domains\MinecraftItemContentModeration\Services\OpenAiItemContentModerationProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

function configureOpenAiModeration(): void
{
    Http::preventStrayRequests();
    config([
        'item_content_moderation.openai.api_key' => 'test-key',
        'item_content_moderation.openai.model' => 'omni-moderation-test',
        'item_content_moderation.openai.categories' => [
            'hate' => 'high',
            'violence/graphic' => 'critical',
        ],
    ]);
}

it('sends non-blank fields in one request and maps configured flagged categories to findings', function () {
    $this->travelTo('2026-12-08 14:00:00');
    configureOpenAiModeration();
    Http::fake([
        'https://api.openai.com/v1/moderations' => Http::response(['results' => [
            [
                'categories' => ['hate' => false, 'sexual' => true],
                'category_scores' => ['hate' => 0.01, 'sexual' => 0.9],
            ],
            [
                'categories' => ['hate' => true, 'violence/graphic' => true],
                'category_scores' => ['hate' => 0.98, 'violence/graphic' => 'n/a'],
            ],
        ]]),
    ]);

    $results = app(OpenAiItemContentModerationProvider::class)->scan([
        'book.author' => 'Builder',
        'book.pages[0]' => '   ',
        'book.title' => 'Targeted text',
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/moderations'
        && $request->hasHeader('Authorization', 'Bearer test-key')
        && $request['model'] === 'omni-moderation-test'
        && $request['input'] === ['Builder', 'Targeted text']);
    expect(array_map(fn ($result): string => $result->fieldPath, $results))->toBe(['book.author', 'book.title']);
    expect($results[0]->findings)->toBe([]);
    $categoryResults = [
        'flags' => ['hate' => true, 'violence/graphic' => true],
        'scores' => ['hate' => 0.98, 'violence/graphic' => 'n/a'],
    ];
    expect($results[1]->categoryResults)->toBe($categoryResults);
    expect($results[1]->findings)->toBe([
        [
            'rule_identifier' => 'openai.moderation.hate',
            'category' => 'hate',
            'severity' => 'high',
            'match_count' => 1,
            'score' => 0.98,
            'provider' => 'openai',
            'model' => 'omni-moderation-test',
            'category_results' => $categoryResults,
            'scanned_at' => '2026-12-08T14:00:00+00:00',
        ],
        [
            'rule_identifier' => 'openai.moderation.violence/graphic',
            'category' => 'violence/graphic',
            'severity' => 'critical',
            'match_count' => 1,
            'score' => null,
            'provider' => 'openai',
            'model' => 'omni-moderation-test',
            'category_results' => $categoryResults,
            'scanned_at' => '2026-12-08T14:00:00+00:00',
        ],
    ]);
});

it('does not call OpenAI when every field is blank', function () {
    configureOpenAiModeration();
    Http::fake();

    $results = app(OpenAiItemContentModerationProvider::class)->scan(['sign.lines[0]' => '', 'sign.lines[1]' => '  ']);

    expect($results)->toBe([]);
    Http::assertNothingSent();
});

it('refuses to scan without an API key', function (?string $apiKey) {
    configureOpenAiModeration();
    config(['item_content_moderation.openai.api_key' => $apiKey]);
    Http::fake();

    expect(fn () => app(OpenAiItemContentModerationProvider::class)->scan(['item.custom_name' => 'text']))
        ->toThrow(LogicException::class, 'OpenAI moderation is enabled but its API key is not configured.');
    Http::assertNothingSent();
})->with([
    'missing' => [null],
    'blank' => ['  '],
]);

it('wraps a rate limit response so the failure is reported as a rate limit', function () {
    configureOpenAiModeration();
    Http::fake(['https://api.openai.com/v1/moderations' => Http::response(['error' => 'rate limited'], 429)]);

    try {
        app(OpenAiItemContentModerationProvider::class)->scan(['item.custom_name' => 'text']);
        $this->fail('The rate limit was not reported.');
    } catch (LogicException $exception) {
        expect($exception->getMessage())->toBe('OpenAI moderation rate limit reached.')
            ->and($exception->getPrevious())->toBeInstanceOf(RequestException::class);
    }
});

it('rethrows other HTTP errors', function () {
    configureOpenAiModeration();
    Http::fake(['https://api.openai.com/v1/moderations' => Http::response(['error' => 'down'], 500)]);

    expect(fn () => app(OpenAiItemContentModerationProvider::class)->scan(['item.custom_name' => 'text']))
        ->toThrow(RequestException::class);
});

it('wraps a connection failure', function () {
    configureOpenAiModeration();
    Http::fake(['https://api.openai.com/v1/moderations' => fn () => throw new ConnectionException('timed out')]);

    try {
        app(OpenAiItemContentModerationProvider::class)->scan(['item.custom_name' => 'text']);
        $this->fail('The connection failure was not reported.');
    } catch (LogicException $exception) {
        expect($exception->getMessage())->toBe('OpenAI moderation request timed out or could not connect.')
            ->and($exception->getPrevious())->toBeInstanceOf(ConnectionException::class);
    }
});

it('rejects a response that does not match the request', function (array $body, string $message) {
    configureOpenAiModeration();
    Http::fake(['https://api.openai.com/v1/moderations' => Http::response($body)]);

    expect(fn () => app(OpenAiItemContentModerationProvider::class)->scan(['item.custom_name' => 'text']))
        ->toThrow(UnexpectedValueException::class, $message);
})->with([
    'missing results' => [[], 'OpenAI moderation returned an invalid result set.'],
    'wrong result count' => [['results' => [
        ['categories' => [], 'category_scores' => []],
        ['categories' => [], 'category_scores' => []],
    ]], 'OpenAI moderation returned an invalid result set.'],
    'missing category scores' => [['results' => [
        ['categories' => []],
    ]], 'OpenAI moderation returned an invalid category result.'],
]);
