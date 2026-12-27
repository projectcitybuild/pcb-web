<?php

use App\Http\Controllers\Admin\Auditing\ActivityController;
use App\Http\Controllers\Admin\Auditing\BackgroundJobController;
use App\Http\Controllers\Admin\Auditing\CommandExecutionController;
use App\Http\Controllers\Admin\Auditing\ItemContentAudits\ItemContentAuditController;
use App\Http\Controllers\Admin\Auditing\PlayerOpElevationController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [ActivityController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_INDEX);

Route::get('activity', [ActivityController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_ACTIVITY_INDEX);
Route::get('activity/audits/{audit}', [ActivityController::class, 'show'])
    ->name(RoutesWebAdmin::AUDITING_ACTIVITY_AUDIT_SHOW);

Route::get('op-elevations', [PlayerOpElevationController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_INDEX);
Route::get('op-elevations/{elevation}', [PlayerOpElevationController::class, 'show'])
    ->whereNumber('elevation')
    ->name(RoutesWebAdmin::AUDITING_OP_ELEVATIONS_SHOW);

Route::get('command-executions', [CommandExecutionController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_COMMAND_EXECUTIONS_INDEX);

Route::redirect('background-jobs', '/audit/background-jobs/overview');
Route::get('background-jobs/overview', [BackgroundJobController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW);
Route::get('background-jobs/runs', [BackgroundJobController::class, 'runs'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS);
Route::post('background-jobs/runs/retry', [BackgroundJobController::class, 'retryMany'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY_MANY);
Route::get('background-jobs/runs/{run}', [BackgroundJobController::class, 'show'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW);
Route::post('background-jobs/runs/{run}/retry', [BackgroundJobController::class, 'retry'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY);
Route::get('background-jobs/jobs', [BackgroundJobController::class, 'jobs'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_JOBS);
Route::get('background-jobs/scheduled-tasks', [BackgroundJobController::class, 'scheduledTasks'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS);
Route::post('background-jobs/scheduled-tasks/{taskId}/queue', [BackgroundJobController::class, 'queueTask'])
    ->name(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS_QUEUE);

Route::get('item-content-audits', [ItemContentAuditController::class, 'index'])
    ->name(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX);
