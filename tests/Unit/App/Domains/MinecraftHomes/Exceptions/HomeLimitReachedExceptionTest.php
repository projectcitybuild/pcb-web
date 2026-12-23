<?php

use App\Domains\MinecraftHomes\Exceptions\HomeLimitReachedException;
use Illuminate\Http\Request;

/**
 * Every current caller converts this exception into a validation error, so no request reaches render().
 * This guards the response the exception produces if it is ever left uncaught.
 */
it('renders a 400 response with an identifier and the message', function () {
    $exception = new HomeLimitReachedException('You cannot create more than 1 homes');

    $response = $exception->render(Request::create('/'));

    expect($response->getStatusCode())->toBe(400)
        ->and(json_decode($response->getContent(), true))->toBe([
            'id' => 'home_limit_reached',
            'message' => 'You cannot create more than 1 homes',
        ]);
});
