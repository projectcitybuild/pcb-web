<?php

use App\Http\Controllers\Api\v3\Server\MinecraftRegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('registrations')->group(function () {
    Route::post('/', [MinecraftRegisterController::class, 'store'])
        ->middleware('throttle:3,1');
    Route::post('verify', [MinecraftRegisterController::class, 'verify'])
        ->middleware('throttle:12,1');
});
