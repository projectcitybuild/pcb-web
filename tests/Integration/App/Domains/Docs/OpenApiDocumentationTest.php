<?php

use Dedoc\Scramble\Contracts\RouteProvider;
use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\OperationBuilder;
use Dedoc\Scramble\Support\RouteProviders\FilterableRouteProvider;
use Illuminate\Routing\Route;

/**
 * Generates the v3 OpenAPI document for the given route URIs only.
 *
 * @param  list<string>  $uris
 * @return array<string, mixed>
 */
function generateV3OpenApiDocument(array $uris): array
{
    $config = Scramble::getGeneratorConfig('v3');
    $routes = new FilterableRouteProvider(
        app(RouteProvider::class),
        fn (Route $route): bool => in_array($route->uri(), $uris, true),
    );

    return (new Generator(app(OperationBuilder::class), $routes))
        ->generate($config)
        ->spec($config->openApiVersion());
}

it('documents a Laravel Data response with native nullable types and every property required', function () {
    $document = generateV3OpenApiDocument(['v3/server/connection/authorize']);

    expect($document['paths']['/v3/server/connection/authorize']['post']['responses']['200']['content']['application/json']['schema'])
        ->toBe(['$ref' => '#/components/schemas/MinecraftConnectionAuthData'])
        ->and($document['components']['schemas']['MinecraftConnectionAuthData']['required'])->toBe(['bans', 'player'])
        ->and($document['components']['schemas']['MinecraftConnectionRoleData'])->toBe([
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'name' => ['type' => 'string'],
                'minecraft_name' => ['type' => ['string', 'null']],
                'minecraft_hover_text' => ['type' => ['string', 'null']],
                'minecraft_display_name' => ['type' => ['string', 'null']],
                'role_type' => ['type' => ['string', 'null']],
                'display_priority' => ['type' => ['integer', 'null']],
            ],
            'required' => [
                'id',
                'name',
                'minecraft_name',
                'minecraft_hover_text',
                'minecraft_display_name',
                'role_type',
                'display_priority',
            ],
            'title' => 'MinecraftConnectionRoleData',
        ]);
});

it('documents optional Laravel Data properties as not required, with their format and integer range', function () {
    $document = generateV3OpenApiDocument(['v3/server/stats']);

    $schema = $document['components']['schemas']['MinecraftPlayerStatsData'];

    expect($schema)->not->toHaveKey('required')
        ->and($schema['properties']['blocks_placed'])->toBe([
            'type' => 'integer',
            'format' => 'int64',
            'minimum' => 0,
        ]);
});

it('documents v3 not-found, gone and validation errors with JSON error bodies', function () {
    $document = generateV3OpenApiDocument(['v3/server/register', 'v3/warps/{warp}']);

    $messageSchema = [
        'type' => 'object',
        'properties' => ['message' => ['type' => 'string']],
        'required' => ['message'],
    ];

    expect($document['paths']['/v3/server/register']['put']['responses']['410']['content']['application/json']['schema'])
        ->toBe($messageSchema)
        ->and($document['components']['responses']['ModelNotFoundException']['content']['application/json']['schema'])
        ->toBe($messageSchema)
        ->and($document['components']['responses']['ValidationException']['content']['application/json']['schema'])
        ->toBe([
            'type' => 'object',
            'properties' => [
                'message' => ['type' => 'string'],
                'errors' => [
                    'type' => 'object',
                    'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
            ],
            'required' => ['message', 'errors'],
        ]);
});
