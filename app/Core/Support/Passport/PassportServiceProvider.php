<?php

namespace App\Core\Support\Passport;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Http\Controllers\Api\OAuthController;
use App\Models\OAuthClient;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

final class PassportServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot()
    {
        // For legacy compatibility with non-UUID client IDs (BookStack)
        Passport::$clientUuids = false;
        Passport::useClientModel(OAuthClient::class);

        if (! $this->app->routesAreCached()) {
            Route::get('oauth/me', [OAuthController::class, 'show'])
                ->middleware('auth:api');
        }

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('passport:purge', 'Purge expired login tokens')
                ->withoutOverlapping()
                ->hourly();
        });

        Passport::tokensExpireIn(now()->addMinutes(30));
        Passport::refreshTokensExpireIn(now()->addDays(21));
        Passport::personalAccessTokensExpireIn(now()->addMonth());
        Passport::tokensCan([
            'openid' => 'Authenticate via OpenID Connect',
            'profile' => 'Access account profile information',
            'email' => 'Access the account email address',
            'discord.roles.sync' => 'Synchronize Discord roles',
            'discord.review-discussions.write' => 'Synchronize Discord review discussion messages and threads',
        ]);
        Passport::setDefaultScope(['openid']);
    }
}
