<?php

use App\Domains\MinecraftHomes\Data\HomeCount;

it('constructs', function () {
    $count = new HomeCount(
        used: 1,
        allowed: 2,
        sources: [
            'trusted' => 3,
        ],
    );

    expect($count->used)->toBe(1)
        ->and($count->allowed)->toBe(2)
        ->and($count->sources)->toBe(['trusted' => 3]);
});

it('throws if sources is invalid format', function (array $sources) {
    expect(fn () => new HomeCount(
        used: 1,
        allowed: 2,
        sources: $sources,
    ))->toThrow(InvalidArgumentException::class, 'sources must be of type [string => int]');
})->with([
    'list of ints' => [[1, 2]],
    'string value' => [['foo' => 'bar']],
    'int key' => [[1 => 2]],
]);

it('is at the limit when used reaches or exceeds allowed', function (int $used, int $allowed, bool $atLimit) {
    $count = new HomeCount(used: $used, allowed: $allowed, sources: []);

    expect($count->atLimit())->toBe($atLimit);
})->with([
    'below limit' => [1, 2, false],
    'at limit' => [2, 2, true],
    'above limit' => [3, 2, true],
]);
