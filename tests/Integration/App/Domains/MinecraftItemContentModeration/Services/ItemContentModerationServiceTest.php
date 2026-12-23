<?php

use App\Domains\MinecraftItemContentModeration\Services\ItemContentModerationService;
use Illuminate\Support\Facades\Http;
use Tests\Support\ItemContentModeration;

it('scans a plain string as a single item content field with Blasp only when OpenAI is disabled', function () {
    Http::preventStrayRequests();
    config(['item_content_moderation.openai.enabled' => false]);
    ItemContentModeration::fakeBlaspDetections(['Some text' => 'extreme']);

    $scan = app(ItemContentModerationService::class)->scan('Some text');

    expect($scan['results'])->toHaveCount(1)
        ->and($scan['results'][0]['provider'])->toBe('blasp')
        ->and($scan['results'][0]['field_path'])->toBe('item.content');
    expect($scan['findings'])->toHaveCount(1)
        ->and($scan['findings'][0])->toMatchArray([
            'provider' => 'blasp',
            'severity' => 'high',
            'field_path' => 'item.content',
        ]);
});

it('combines Blasp and OpenAI results and tags each finding with its field', function () {
    Http::preventStrayRequests();
    config([
        'item_content_moderation.openai.enabled' => true,
        'item_content_moderation.openai.api_key' => 'test-key',
        'item_content_moderation.openai.categories' => ['hate' => 'high'],
    ]);
    ItemContentModeration::fakeBlaspDetections(['Calm page' => 'moderate']);
    Http::fake(['https://api.openai.com/v1/moderations' => Http::response(['results' => [
        ['categories' => ['hate' => false], 'category_scores' => ['hate' => 0.01]],
        ['categories' => ['hate' => true], 'category_scores' => ['hate' => 0.97]],
    ]])]);

    $scan = app(ItemContentModerationService::class)->scan([
        'book.pages[0]' => 'Calm page',
        'book.title' => 'Targeted text',
    ]);

    expect(array_map(fn (array $result): string => $result['provider'].':'.$result['field_path'], $scan['results']))
        ->toBe(['blasp:book.pages[0]', 'blasp:book.title', 'openai:book.pages[0]', 'openai:book.title']);
    expect(array_map(fn (array $finding): string => $finding['provider'].':'.$finding['field_path'].':'.$finding['severity'], $scan['findings']))
        ->toBe(['blasp:book.pages[0]:low', 'openai:book.title:high']);
});
