<?php

use App\Http\Controllers\Api\v3\Bans\PlayerBanController;
use Illuminate\Support\Facades\Route;

Route::prefix('bans/uuid')->group(function () {
    Route::put('{banId}', [PlayerBanController::class, 'update']);
    Route::delete('{banId}', [PlayerBanController::class, 'delete']);
});
