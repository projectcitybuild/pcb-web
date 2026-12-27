<?php

use Dedoc\Scramble\Contracts\RouteProvider;
use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\OperationBuilder;
use Dedoc\Scramble\Support\RouteProviders\FilterableRouteProvider;
use Illuminate\Routing\Route;

/**
 * Generates the OpenAPI document of an API for the given route URIs only.
 *
 * @param  list<string>  $uris
 * @return array<string, mixed>
 */
function generateV3OpenApiDocument(array $uris, string $api = 'v3'): array
{
    $config = Scramble::getGeneratorConfig($api);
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
    $document = generateV3OpenApiDocument(['v3/server/ingest/player-stats']);

    $schema = $document['components']['schemas']['MinecraftPlayerStatsData'];

    expect($schema)->not->toHaveKey('required')
        ->and($schema['properties']['blocks_placed'])->toBe([
            'type' => 'integer',
            'format' => 'int64',
            'minimum' => 0,
        ]);
});

it('documents v3 not-found, gone and validation errors with JSON error bodies', function () {
    $document = generateV3OpenApiDocument(['v3/registrations/verify', 'v3/warps/{warp}']);

    $messageSchema = [
        'type' => 'object',
        'properties' => ['message' => ['type' => 'string']],
        'required' => ['message'],
    ];

    expect($document['paths']['/v3/registrations/verify']['post']['responses']['410']['content']['application/json']['schema'])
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

it('documents the fields of an event form request inside its payload only', function (string $uri, string $schemaName, string $field, string $api) {
    $document = generateV3OpenApiDocument([$uri], $api);

    $schema = $document['components']['schemas'][$schemaName];

    expect(array_keys($schema['properties']))->toBe(['event_id', 'event_type', 'payload'])
        ->and($schema['required'])->toBe(['event_id', 'event_type', 'payload'])
        ->and(array_keys($schema['properties']['payload']['properties']))->toBe([$field])
        ->and($schema['properties']['payload']['required'])->toBe([$field]);
})->with([
    'player stats' => ['v3/server/ingest/player-stats', 'StoreMinecraftStatsRequest', 'players'],
    'player world times' => ['v3/server/ingest/world-times', 'StoreMinecraftPlayerWorldTimesRequest', 'increments'],
])->with([
    'v3 document' => 'v3',
    'default document, which PCBridge downloads' => 'default',
]);

it('documents event payloads that a controller validates separately as objects', function (string $uri, array $required) {
    $document = generateV3OpenApiDocument([$uri]);

    $payload = $document['paths']["/{$uri}"]['post']['requestBody']['content']['application/json']['schema']['properties']['payload'];

    expect($payload['type'])->toBe('object')
        ->and($payload['required'])->toBe($required);
})->with([
    'vote' => ['v3/server/ingest/votes', ['player_uuid', 'service_name', 'address', 'timestamp']],
    'player kill' => ['v3/server/ingest/kills', ['attacker_uuid', 'victim_uuid', 'killed_at']],
    'ban' => ['v3/server/ingest/bans', ['banned_uuid', 'banned_alias']],
]);

it('documents a Laravel Data object property with its PHPDoc array shape', function () {
    $document = generateV3OpenApiDocument(['v3/server/config']);

    $config = $document['components']['schemas']['MinecraftConfigApiData']['properties']['config'];

    expect($config['type'])->toBe(['object', 'null'])
        ->and($config)->not->toHaveKey('required')
        ->and($config['properties']['warps']['properties']['items_per_page'])->toBe(['type' => 'integer'])
        ->and($config['properties'])->toHaveKey('watchdog');
});

it('documents the result of a versioned ban event with its possible statuses', function () {
    $document = generateV3OpenApiDocument(['v3/server/ingest/bans']);

    $result = $document['components']['schemas']['PlayerBanEventResultData'];

    expect($result['required'])->toBe(['status', 'state_version'])
        ->and($result['properties']['status'])->toBe(['$ref' => '#/components/schemas/PlayerBanEventStatus'])
        ->and($document['components']['schemas']['PlayerBanEventStatus']['enum'])->toBe(['applied', 'stale'])
        ->and($result['properties']['state_version'])->toBe(['type' => 'integer', 'format' => 'int64', 'minimum' => 0]);
});
