<?php

use App\Core\Data\Exceptions\NotImplementedException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::domain(config('app.api_url'))->get('/v3/test-base-http-exception', fn () => throw new NotImplementedException);
    Route::domain(config('app.api_url'))->get('/test-base-http-exception-outside-v3', fn () => throw new NotImplementedException);
    Route::get('/test-base-http-exception', fn () => throw new NotImplementedException);
});

it('renders the exception as the API error envelope with its status on the API host', function () {
    $this->getJson('http://'.config('app.api_url').'/v3/test-base-http-exception')
        ->assertServiceUnavailable()
        ->assertExactJson([
            'error' => [
                'id' => 'not_implemented',
                'title' => '',
                'detail' => 'This feature is not implemented. Please report this error.',
                'status' => 503,
            ],
        ]);
});

it('falls back to a server error without the API envelope outside the v3 API', function (string $url) {
    $this->getJson($url)
        ->assertInternalServerError()
        ->assertJsonMissingPath('error.id');
})->with([
    'web host' => fn () => config('app.url').'/test-base-http-exception',
    'API host outside v3' => fn () => 'http://'.config('app.api_url').'/test-base-http-exception-outside-v3',
]);
