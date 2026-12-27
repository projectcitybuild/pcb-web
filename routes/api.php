<?php

use App\Http\Routes\RoutesApi;
use Illuminate\Support\Facades\Route;

Route::domain(config('app.api_url'))->group(function () {
    Route::get('/', fn () => ['status' => 'ok']);

    Route::get('version', fn () => response()->json([
        'name' => config('app.name'),
        'version' => config('app.version'),
        'commit' => config('app.commit'),
        'environment' => config('app.env'),
    ]))->name(RoutesApi::VERSION);

    Route::prefix('v3')->group(function () {
        require __DIR__.'/api/v3/discord.php';

        // Everything else is for game servers. Keep new routes in this group, because reads also return private data,
        // such as the locations of players.
        Route::middleware('require-server-token')->group(function () {
            require __DIR__.'/api/v3/server.php';
            require __DIR__.'/api/v3/ingest.php';
            require __DIR__.'/api/v3/registrations.php';
            require __DIR__.'/api/v3/bans.php';
            require __DIR__.'/api/v3/builds.php';
            require __DIR__.'/api/v3/warps.php';
            require __DIR__.'/api/v3/players.php';
        });
    });
});
