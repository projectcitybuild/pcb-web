<?php

use App\Http\Controllers\Front\BanAppeal\BanAppealController;
use App\Http\Controllers\Front\BanAppeal\BanAppealFormController;
use App\Http\Controllers\Front\BanAppeal\BanAppealSearchController;
use App\Http\Controllers\Front\BanlistController;
use App\Http\Controllers\Front\BuilderRankApplicationController;
use App\Http\Controllers\Front\ContactController;
use App\Http\Controllers\Front\DonationController;
use App\Http\Controllers\Front\HomeController;
use App\Http\Controllers\Front\InstagramImageController;
use App\Http\Controllers\Front\LeaderboardController;
use App\Http\Controllers\Front\PlayerReportController;
use App\Http\Controllers\Front\PublicProfileController;
use App\Http\Controllers\Front\ShopController;
use App\Http\Controllers\Front\StaffApplicationController;
use App\Http\Controllers\Front\VoteController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Support\Facades\Route;

/*
 * Laravel counts all `throttle` limits of a person together, unless the last argument names a separate counter. Forms
 * that check the password share one on purpose, so that using several forms does not allow more guesses.
 */

Route::get('/', HomeController::class)
    ->name(RoutesWebFront::FRONT_HOME);

Route::get('instagram-images/{imageKey}', InstagramImageController::class)
    ->where('imageKey', '[a-f0-9]{64}')
    ->name(RoutesWebFront::FRONT_INSTAGRAM_IMAGE);

Route::view('connect', 'front.pages.connect')
    ->name(RoutesWebFront::FRONT_CONNECT);

Route::get('maps', fn () => view('front.pages.maps'))
    ->name(RoutesWebFront::FRONT_MAPS);

Route::get('vote-new', [VoteController::class, 'index'])
    ->name(RoutesWebFront::FRONT_VOTE);

Route::get('leaderboards', [LeaderboardController::class, 'index'])
    ->name(RoutesWebFront::FRONT_LEADERBOARDS);

Route::get('profile/{minecraft_uuid}', [PublicProfileController::class, 'show'])
    ->name(RoutesWebFront::FRONT_PROFILE_SHOW);

Route::prefix('player-report')->group(function () {
    Route::get('/', [PlayerReportController::class, 'create'])
        ->name(RoutesWebFront::REPORT);

    Route::post('/', [PlayerReportController::class, 'store'])
        ->name(RoutesWebFront::REPORT_SUBMIT)
        ->middleware('throttle:5,1,player-report');
});

Route::prefix('contact')->group(function () {
    Route::get('/', [ContactController::class, 'index'])
        ->name(RoutesWebFront::FRONT_CONTACT);

    Route::post('/', [ContactController::class, 'store'])
        ->name(RoutesWebFront::FRONT_CONTACT_SUBMIT)
        ->middleware('throttle:3,1,contact');
});

Route::prefix('donate')->group(function () {
    Route::get('/', [DonationController::class, 'index'])
        ->name(RoutesWebFront::FRONT_DONATE);

    Route::post('checkout', [DonationController::class, 'checkout'])
        ->name(RoutesWebFront::FRONT_DONATIONS_CHECKOUT);

    Route::get('success', [DonationController::class, 'success'])
        ->name(RoutesWebFront::FRONT_DONATE_SUCCESS);
});

Route::prefix('shop')->group(function () {
    Route::get('/', [ShopController::class, 'index'])
        ->name(RoutesWebFront::FRONT_SHOP);

    Route::post('buy', [ShopController::class, 'buy'])
        ->name(RoutesWebFront::FRONT_SHOP_BUY)
        ->middleware('throttle:30,1,shop-buy');

    Route::post('checkout', [ShopController::class, 'checkout'])
        ->name(RoutesWebFront::FRONT_SHOP_CHECKOUT)
        ->middleware('throttle:10,1,shop-checkout');

    Route::get('success', [ShopController::class, 'success'])
        ->name(RoutesWebFront::FRONT_SHOP_SUCCESS);
});

Route::prefix('rank-up')->middleware(['auth', 'activated', 'mfa'])->group(function () {
    Route::get('/', [BuilderRankApplicationController::class, 'create'])
        ->name(RoutesWebFront::FRONT_RANK_UP);

    Route::post('/', [BuilderRankApplicationController::class, 'store'])
        ->name(RoutesWebFront::FRONT_RANK_UP_SUBMIT);

    Route::get('{application}', [BuilderRankApplicationController::class, 'show'])
        ->name(RoutesWebFront::FRONT_RANK_UP_STATUS);
});

Route::prefix('staff-apply')->middleware(['auth', 'activated', 'mfa'])->group(function () {
    Route::get('/', [StaffApplicationController::class, 'create'])
        ->name(RoutesWebFront::FRONT_STAFF_APPLY);

    Route::post('/', [StaffApplicationController::class, 'store'])
        ->name(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT);

    Route::get('{application}', [StaffApplicationController::class, 'show'])
        ->name(RoutesWebFront::FRONT_STAFF_APPLY_STATUS);
});

Route::prefix('appeal')->group(function () {
    Route::view('/', 'front.pages.ban-appeal.index')
        ->name(RoutesWebFront::FRONT_APPEAL);

    Route::get('search', [BanAppealSearchController::class, 'index'])
        ->name(RoutesWebFront::FRONT_APPEAL_SEARCH)
        ->middleware('throttle:15,1,ban-appeal-search');

    Route::prefix('create')->group(function () {
        Route::get('/', [BanAppealFormController::class, 'index'])
            ->name(RoutesWebFront::FRONT_APPEAL_FORM);

        Route::post('/', [BanAppealFormController::class, 'store'])
            ->name(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT)
            ->middleware('throttle:8,1,ban-appeal');

        Route::get('{ban}', [BanAppealFormController::class, 'show'])
            ->name(RoutesWebFront::FRONT_APPEAL_FORM_PREFILLED);
    });

    Route::get('{banAppeal}', [BanAppealController::class, 'show'])
        ->name(RoutesWebFront::FRONT_APPEAL_SHOW);
});

Route::prefix('bans')->group(function () {
    Route::get('/', [BanlistController::class, 'index'])
        ->name(RoutesWebFront::FRONT_BANLIST);

    Route::get('{ban}', [BanlistController::class, 'show'])
        ->name(RoutesWebFront::FRONT_BANS_DETAILS);

    Route::get('{ban}/appeal', [BanAppealFormController::class, 'show'])
        ->name(RoutesWebFront::FRONT_APPEAL_CREATE);

    Route::post('{ban}/appeal', [BanAppealFormController::class, 'store'])
        ->name(RoutesWebFront::FRONT_APPEAL_SUBMIT)
        ->middleware('throttle:8,1,ban-appeal');
});
