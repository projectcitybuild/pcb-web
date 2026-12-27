<?php

use App\Http\Controllers\Admin\Manage\HomeController as ManageHomeController;
use App\Http\Controllers\Admin\Review\HomeController as ReviewHomeController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests;
use Illuminate\Support\Facades\Route;
use Inertia\EncryptHistoryMiddleware;

Route::prefix('manage')
    ->middleware([
        'auth',
        'activated',
        'mfa',
        'can:access-manage',
        'require-mfa',
        EncryptHistoryMiddleware::class,
        HandlePrecognitiveRequests::class,
    ])
    ->group(function () {
        Route::get('/', ManageHomeController::class)
            ->name(RoutesWebAdmin::MANAGE_INDEX);

        require __DIR__.'/admin/manage/accounts.php';
        require __DIR__.'/admin/manage/players.php';
        require __DIR__.'/admin/manage/minecraft.php';
        require __DIR__.'/admin/manage/shop.php';
        require __DIR__.'/admin/manage/community.php';
        require __DIR__.'/admin/manage/access.php';
    });

Route::prefix('review')
    ->middleware([
        'auth',
        'activated',
        'mfa',
        'can:access-review',
        'require-mfa',
        EncryptHistoryMiddleware::class,
        HandlePrecognitiveRequests::class,
    ])
    ->group(function () {
        Route::get('/', ReviewHomeController::class)
            ->name(RoutesWebAdmin::REVIEW_INDEX);

        require __DIR__.'/admin/review.php';
    });

Route::prefix('audit')
    ->middleware([
        'auth',
        'activated',
        'mfa',
        'can:access-audit',
        'require-mfa',
        EncryptHistoryMiddleware::class,
        HandlePrecognitiveRequests::class,
    ])
    ->group(function () {
        require __DIR__.'/admin/audit.php';
    });

Route::prefix('analyze')
    ->middleware([
        'auth',
        'activated',
        'mfa',
        'can:access-analyze',
        'require-mfa',
        EncryptHistoryMiddleware::class,
        HandlePrecognitiveRequests::class,
    ])
    ->group(function () {
        require __DIR__.'/admin/analyze.php';
    });
