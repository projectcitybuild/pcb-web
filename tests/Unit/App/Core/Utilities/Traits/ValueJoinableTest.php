<?php

use App\Domains\MinecraftBans\Data\UnbanType;

it('lists every case value in declaration order', function () {
    expect(UnbanType::values())->toBe(['expired', 'manual', 'appealed']);
});

it('joins every case value with commas', function () {
    expect(UnbanType::allJoined())->toBe('expired,manual,appealed');
});

it('joins only the given case values with commas', function () {
    expect(UnbanType::joined(UnbanType::APPEALED, UnbanType::EXPIRED))->toBe('appealed,expired');
});
