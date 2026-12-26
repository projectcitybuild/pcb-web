<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * The URL of a route, with a value for each parameter that the route accepts.
 */
function urlOfApiRoute(Route $route): string
{
    $candidates = ['1', MinecraftUUID::random()->full(), '123456789012345678'];
    $path = $route->uri();

    foreach ($route->parameterNames() as $name) {
        $pattern = $route->wheres[$name] ?? '.+';
        $value = Arr::first($candidates, fn (string $candidate): bool => preg_match("/^(?:$pattern)$/", $candidate) === 1);
        $path = str_replace('{'.$name.'}', $value, $path);
    }

    return "http://api.localhost/$path";
}

it('rejects a request without credentials on every v3 route', function () {
    $statuses = collect(RouteFacade::getRoutes()->getRoutes())
        ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'v3/'))
        ->mapWithKeys(fn (Route $route): array => [
            "{$route->methods()[0]} {$route->uri()}" => $this->json($route->methods()[0], urlOfApiRoute($route))->status(),
        ]);

    expect($statuses)->not->toBeEmpty()
        ->and($statuses->reject(fn (int $status): bool => $status === 401)->all())->toBe([]);
});
