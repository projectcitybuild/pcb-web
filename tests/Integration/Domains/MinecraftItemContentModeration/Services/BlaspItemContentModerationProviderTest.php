<?php

use App\Domains\MinecraftItemContentModeration\Services\BlaspItemContentModerationProvider;
use Tests\Support\ItemContentModeration;

it('maps Blasp severities to alert severities and drops mild matches', function (string $blaspSeverity, ?string $expectedSeverity) {
    $this->travelTo('2026-12-08 14:00:00');
    ItemContentModeration::fakeBlaspDetections(['Some text' => $blaspSeverity]);

    $results = app(BlaspItemContentModerationProvider::class)->scan(['sign.lines[0]' => 'Some text']);

    expect($results)->toHaveCount(1);
    expect($results[0])
        ->provider->toBe('blasp')
        ->model->toBe('blasp-english')
        ->fieldPath->toBe('sign.lines[0]')
        ->scannedAt->toBe('2026-12-08T14:00:00+00:00')
        ->categoryResults->toBe(['profanity' => ['flagged' => true, 'match_count' => 1]]);
    expect($results[0]->findings)->toBe($expectedSeverity === null ? [] : [[
        'rule_identifier' => 'blasp.profanity',
        'category' => 'profanity',
        'severity' => $expectedSeverity,
        'match_count' => 1,
        'provider' => 'blasp',
        'model' => 'blasp-english',
        'category_results' => ['profanity' => ['flagged' => true, 'match_count' => 1]],
        'scanned_at' => '2026-12-08T14:00:00+00:00',
    ]]);
})->with([
    'mild' => ['mild', null],
    'moderate' => ['moderate', 'low'],
    'high' => ['high', 'medium'],
    'extreme' => ['extreme', 'high'],
]);

it('returns one unflagged result per clean field', function () {
    $results = app(BlaspItemContentModerationProvider::class)->scan([
        'book.pages[0]' => 'A calm place to build and share.',
        'book.title' => 'Field notes',
    ]);

    expect(array_map(fn ($result): string => $result->fieldPath, $results))->toBe(['book.pages[0]', 'book.title']);
    foreach ($results as $result) {
        expect($result->findings)->toBe([])
            ->and($result->categoryResults['profanity']['flagged'])->toBeFalse();
    }
});

it('detects real profanity, including punctuation-obfuscated words', function (string $text) {
    $results = app(BlaspItemContentModerationProvider::class)->scan(['item.custom_name' => $text]);

    expect($results[0]->findings)->toHaveCount(1)
        ->and($results[0]->findings[0]['severity'])->toBe('medium');
})->with([
    'punctuation-obfuscated profanity' => ['f.u.c.k'],
    'strong profanity' => ['shithead'],
]);

it('does not flag the harmless label test 3', function () {
    $results = app(BlaspItemContentModerationProvider::class)->scan(['sign.lines[0]' => 'test 3']);

    expect($results[0]->findings)->toBe([])
        ->and($results[0]->categoryResults['profanity']['flagged'])->toBeFalse();
});

it('does not treat non-profane abuse, hate speech or threats as profanity', function (string $text) {
    $results = app(BlaspItemContentModerationProvider::class)->scan(['item.custom_name' => $text]);

    expect($results[0]->findings)->toBe([]);
})->with([
    'personal abuse' => ['Nobody wants you here.'],
    'self-harm encouragement' => ['You should kill yourself.'],
    'targeted hate' => ['Kill all immigrants.'],
    'violent threat' => ['I will kill you.'],
]);
