<?php

namespace Tests\Unit\App;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\Rules\Password;

it('uses a four-character password minimum in local development', function () {
    config(['app.env' => 'local']);

    expect(Password::default()->appliedRules())->toMatchArray([
        'min' => 4,
        'max' => null,
        'uncompromised' => false,
    ]);
});

it('requires longer uncompromised passwords outside local development', function () {
    config(['app.env' => 'production']);

    expect(Password::default()->appliedRules())->toMatchArray([
        'min' => 12,
        'max' => 128,
        'uncompromised' => true,
    ]);
});

it('renders dates in Blade templates in the site-wide display format', function () {
    $html = Blade::render('{{ $date }}', ['date' => Carbon::parse('2026-01-05 09:07:30')]);

    expect($html)->toBe('5 Jan 2026 09:07');
});
