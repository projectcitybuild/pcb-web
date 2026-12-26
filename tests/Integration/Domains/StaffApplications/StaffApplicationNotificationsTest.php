<?php

use App\Core\Data\NotificationChannel;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Domains\StaffApplications\Notifications\StaffAppApprovedNotification;
use App\Domains\StaffApplications\Notifications\StaffAppDeclinedNotification;
use App\Domains\StaffApplications\Notifications\StaffAppSubmittedNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;

/**
 * @param  array<string, mixed>  $attributes
 */
function unsavedStaffApplication(int $id, array $attributes = []): StaffApplication
{
    $application = StaffApplication::factory()->make($attributes + ['account_id' => null]);
    $application->id = $id;
    $application->setRelation('account', Account::factory()->make(['username' => 'Applicant']));

    return $application;
}

it('emails a successful applicant a link to their application', function () {
    $application = unsavedStaffApplication(5);
    $notification = new StaffAppApprovedNotification($application);

    $mail = $notification->toMail($application->account);

    expect($notification->via($application->account))->toBe([NotificationChannel::MAIL->value])
        ->and($mail->subject)->toBe('Your staff application was successful')
        ->and($mail->greeting)->toBe('Hi Applicant,')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, 5));
});

it('emails an unsuccessful applicant the reason', function () {
    $application = unsavedStaffApplication(5, ['denied_reason' => 'Please gain more experience first']);
    $notification = new StaffAppDeclinedNotification($application);

    $mail = $notification->toMail($application->account);

    expect($notification->via($application->account))->toBe([NotificationChannel::MAIL->value])
        ->and($mail->subject)->toBe('Your staff application was unsuccessful')
        ->and($mail->introLines)->toContain('Please gain more experience first');
});

it('mentions the configured review role in the Discord thread', function () {
    config(['discord.staff_application_review_role_id' => '1234']);
    $application = unsavedStaffApplication(5, [
        'minecraft_alias' => 'Applicant',
        'team' => StaffTeam::EVENTS,
        'services_used' => ['minecraft', 'not-a-service'],
        'has_been_banned' => true,
    ]);

    $message = (new StaffAppSubmittedNotification($application))->toDiscord($application);
    $fields = collect($message->embeds[0]->fields)->pluck('value', 'name');

    expect($message->content)->toStartWith('<@&1234> A staff application has arrived.')
        ->and($message->threadName)->toBe('Applicant ('.StaffTeam::EVENTS->humanReadable().')')
        ->and($message->embeds[0]->url)->toBe(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, 5))
        ->and($fields['Uses'])->toBe('Minecraft (in-game), not-a-service')
        ->and($fields['Previously banned'])->toBe('Yes');
});

it('omits the role mention when no review role is configured', function () {
    config(['discord.staff_application_review_role_id' => null]);
    $application = unsavedStaffApplication(5);

    $message = (new StaffAppSubmittedNotification($application))->toDiscord($application);

    expect($message->content)->toStartWith('A staff application has arrived.');
});

it('marks the discussion failed when the submission notification fails before a thread exists', function () {
    $application = StaffApplication::factory()->create();
    $discussion = app(ReviewDiscussionService::class)->findOrCreate($application);

    (new StaffAppSubmittedNotification($application))->failed(new RuntimeException('Discord is unavailable'));

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::FAILED);
});

it('keeps a linked discussion active when the submission notification fails afterwards', function () {
    $application = StaffApplication::factory()->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active()->create();

    (new StaffAppSubmittedNotification($application))->failed(new RuntimeException('Mail is unavailable'));

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ACTIVE);
});
