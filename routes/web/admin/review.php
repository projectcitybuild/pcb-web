<?php

use App\Http\Controllers\Admin\Review\BanAppeals\BanAppealController;
use App\Http\Controllers\Admin\Review\BuilderRanks\BuilderRankDiscussionMessagesController;
use App\Http\Controllers\Admin\Review\BuilderRanks\BuilderRanksController;
use App\Http\Controllers\Admin\Review\PlayerReports\PlayerReportController;
use App\Http\Controllers\Admin\Review\SecurityAlerts\SecurityAlertController;
use App\Http\Controllers\Admin\Review\StaffApplications\StaffApplicationDiscussionMessagesController;
use App\Http\Controllers\Admin\Review\StaffApplications\StaffApplicationsController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('builder-ranks', [BuilderRanksController::class, 'index'])
    ->name(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX);
Route::get('builder-ranks/{application}', [BuilderRanksController::class, 'show'])
    ->name(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW);
Route::get('builder-ranks/{application}/discussion/messages', BuilderRankDiscussionMessagesController::class)
    ->name(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES);
Route::post('builder-ranks/{application}/approve', [BuilderRanksController::class, 'approve'])
    ->name(RoutesWebAdmin::REVIEW_BUILDER_RANKS_APPROVE);
Route::post('builder-ranks/{application}/deny', [BuilderRanksController::class, 'deny'])
    ->name(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DENY);

Route::get('staff-applications', [StaffApplicationsController::class, 'index'])
    ->name(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX);
Route::get('staff-applications/{application}', [StaffApplicationsController::class, 'show'])
    ->name(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW);
Route::get('staff-applications/{application}/discussion/messages', StaffApplicationDiscussionMessagesController::class)
    ->name(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES);
Route::post('staff-applications/{application}/approve', [StaffApplicationsController::class, 'approve'])
    ->name(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_APPROVE);
Route::post('staff-applications/{application}/deny', [StaffApplicationsController::class, 'deny'])
    ->name(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY);

Route::get('ban-appeals', [BanAppealController::class, 'index'])
    ->name(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX);
Route::get('ban-appeals/{ban_appeal}', [BanAppealController::class, 'show'])
    ->name(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW);
Route::match(['PUT', 'PATCH'], 'ban-appeals/{ban_appeal}', [BanAppealController::class, 'update'])
    ->name(RoutesWebAdmin::REVIEW_BAN_APPEALS_UPDATE);

Route::get('player-reports', [PlayerReportController::class, 'index'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX);
Route::get('player-reports/{playerReport}', [PlayerReportController::class, 'show'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW);
Route::delete('player-reports/{playerReport}', [PlayerReportController::class, 'destroy'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_DESTROY);
Route::get('player-reports/{playerReport}/assignable-accounts', [PlayerReportController::class, 'searchAssignableAccounts'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH);
Route::put('player-reports/{playerReport}/assignees', [PlayerReportController::class, 'updateAssignees'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE);
Route::put('player-reports/{playerReport}/visibility', [PlayerReportController::class, 'updateVisibility'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE);
Route::post('player-reports/{playerReport}/assignees/self', [PlayerReportController::class, 'assignToSelf'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_SELF);
Route::put('player-reports/{playerReport}/complete', [PlayerReportController::class, 'complete'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE);
Route::get('player-reports/{playerReport}/attachments/{attachment}', [PlayerReportController::class, 'downloadAttachment'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD);
Route::get('player-reports/{playerReport}/attachments/{attachment}/preview', [PlayerReportController::class, 'previewAttachment'])
    ->name(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW);

Route::get('security-alerts', [SecurityAlertController::class, 'index'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_INDEX);
Route::get('security-alerts/{securityAlert}', [SecurityAlertController::class, 'show'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_SHOW);
Route::post('security-alerts/{securityAlert}/assignments/self', [SecurityAlertController::class, 'assignToSelf'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_ASSIGN_SELF);
Route::delete('security-alerts/{securityAlert}/assignment', [SecurityAlertController::class, 'unassign'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_UNASSIGN);
Route::post('security-alerts/{securityAlert}/investigate', [SecurityAlertController::class, 'investigate'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_INVESTIGATE);
Route::post('security-alerts/{securityAlert}/close', [SecurityAlertController::class, 'close'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_CLOSE);
Route::post('security-alerts/{securityAlert}/reopen', [SecurityAlertController::class, 'reopen'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_REOPEN);
Route::post('security-alerts/{securityAlert}/notes', [SecurityAlertController::class, 'addNote'])
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_NOTES_STORE);
Route::delete('security-alerts/{securityAlert}/notes/{activity}', [SecurityAlertController::class, 'deleteNote'])
    ->scopeBindings()
    ->name(RoutesWebAdmin::REVIEW_SECURITY_ALERTS_NOTES_DESTROY);
