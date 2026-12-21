<?php

namespace Tests\Unit\App\Core\Support\Laravel\SignedURL\Adapters;

use App\Core\Support\Laravel\SignedURL\Adapters\LaravelSignedURLGenerator;
use App\Http\Routes\RoutesWebTests;

it('generates a signed URL that carries the parameters and passes signature validation', function () {
    $url = (new LaravelSignedURLGenerator)->make(
        routeName: RoutesWebTests::TEST_SIGNED->value,
        parameters: ['key' => 'value'],
    );

    expect($url)->toContain('key=value');
    $this->get($url)->assertOk();
});

it('rejects a signed URL whose parameters were tampered with', function () {
    $url = (new LaravelSignedURLGenerator)->make(
        routeName: RoutesWebTests::TEST_SIGNED->value,
        parameters: ['key' => 'value'],
    );

    $this->get(str_replace('key=value', 'key=other', $url))->assertForbidden();
});

it('accepts a temporary signed URL until its expiry time', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $url = (new LaravelSignedURLGenerator)->makeTemporary(
        routeName: RoutesWebTests::TEST_SIGNED->value,
        expiresAt: now()->addHour(),
        parameters: ['key' => 'value'],
    );

    $this->travelTo('2026-11-15 12:59:59');

    expect($url)->toContain('key=value');
    $this->get($url)->assertOk();
});

it('rejects a temporary signed URL after its expiry time', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $url = (new LaravelSignedURLGenerator)->makeTemporary(
        routeName: RoutesWebTests::TEST_SIGNED->value,
        expiresAt: now()->addHour(),
        parameters: ['key' => 'value'],
    );

    $this->travelTo('2026-11-15 13:00:01');

    $this->get($url)->assertForbidden();
});
