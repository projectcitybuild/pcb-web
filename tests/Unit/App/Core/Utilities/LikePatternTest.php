<?php

use App\Core\Utilities\LikePattern;

it('wraps text in wildcards and escapes LIKE metacharacters', function (string $text, string $expected) {
    expect(LikePattern::contains($text))->toBe($expected);
})->with([
    'plain text' => ['Notch', '%Notch%'],
    'underscore' => ['a_b', '%a\_b%'],
    'percent' => ['100%', '%100\%%'],
    'backslash' => ['a\\b', '%a\\\\b%'],
    'empty' => ['', '%%'],
]);
