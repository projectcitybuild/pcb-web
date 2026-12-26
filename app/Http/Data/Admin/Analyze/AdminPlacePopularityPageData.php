<?php

namespace App\Http\Data\Admin\Analyze;

use Spatie\LaravelData\Data;

final class AdminPlacePopularityPageData extends Data
{
    /**
     * @param  array{from: string, to: string}  $filters
     * @param  array{totalPlayers: int, worlds: list<array{uuid: string, name: string|null, players: int}>}  $worlds  Players who teleported into each world from another world
     * @param  list<array{from: array{uuid: string, name: string|null}, to: array{uuid: string, name: string|null}, teleports: int, players: int}>  $routes
     * @param  array{popular: list<array{name: string, uses: int, players: int}>, unused: list<string>, unknownUses: int}  $warps
     */
    public function __construct(
        public array $filters,
        public array $worlds,
        public array $routes,
        public array $warps,
    ) {}
}
