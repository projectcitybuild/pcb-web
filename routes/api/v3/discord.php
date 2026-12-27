<?php

use App\Core\Domains\Discord\DiscordSnowflake;
use App\Http\Controllers\Api\v3\Discord\DiscordRoleSyncController;
use App\Http\Controllers\Api\v3\Discord\ReviewDiscussionAssociationController;
use App\Http\Controllers\Api\v3\Discord\ReviewDiscussionMessageController;
use App\Http\Controllers\Api\v3\Discord\ReviewDiscussionThreadController;
use App\Http\Middleware\EnsureDiscordIntegrationClient;
use App\Http\Routes\RoutesApi;
use Illuminate\Support\Facades\Route;

Route::prefix('discord')->group(function () {
    Route::middleware(EnsureDiscordIntegrationClient::using('discord.roles.sync'))
        ->group(function () {
            Route::get('users/{discordUserId}/roles', [DiscordRoleSyncController::class, 'show'])
                ->where('discordUserId', '[0-9]{17,20}')
                ->name(RoutesApi::DISCORD_USERS_ROLES);
        });

    Route::middleware(EnsureDiscordIntegrationClient::using('discord.review-discussions.write'))
        ->group(function () {
            Route::prefix('review-discussions')
                ->group(function () {
                    Route::put('{threadId}', [ReviewDiscussionThreadController::class, 'update'])
                        ->where('threadId', DiscordSnowflake::ROUTE_PATTERN)
                        ->name(RoutesApi::DISCORD_REVIEW_DISCUSSIONS_UPDATE);

                    Route::post('/', [ReviewDiscussionAssociationController::class, 'store'])
                        ->name(RoutesApi::DISCORD_REVIEW_DISCUSSIONS_ASSOCIATE);

                    Route::prefix('{threadId}/messages/{messageId}')
                        ->where(['threadId' => DiscordSnowflake::ROUTE_PATTERN, 'messageId' => DiscordSnowflake::ROUTE_PATTERN])
                        ->group(function () {
                            Route::put('/', [ReviewDiscussionMessageController::class, 'upsert'])
                                ->name(RoutesApi::DISCORD_REVIEW_DISCUSSIONS_MESSAGES_UPSERT);
                            Route::delete('/', [ReviewDiscussionMessageController::class, 'destroy'])
                                ->name(RoutesApi::DISCORD_REVIEW_DISCUSSIONS_MESSAGES_DESTROY);
                        });
                });
        });
});
