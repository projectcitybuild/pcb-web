<?php

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppApprovedNotification;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppDeclinedNotification;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppReminderNotification;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\Role;

/**
 * @param  array<string, mixed>  $attributes
 */
function unsavedBuilderRankApplication(int $id, array $attributes = []): BuilderRankApplication
{
    $application = BuilderRankApplication::factory()->make($attributes + ['account_id' => null]);
    $application->id = $id;
    $application->setRelation('account', Account::factory()->make(['username' => 'Applicant']));

    return $application;
}

it('emails the applicant the role they were promoted to', function () {
    $application = unsavedBuilderRankApplication(7);
    $role = Role::factory()->make(['name' => 'Planner']);
    $notification = new BuilderRankAppApprovedNotification($role);

    $mail = $notification->toMail($application->account);

    expect($notification->via($application->account))->toBe([NotificationChannel::MAIL->value])
        ->and($notification->viaQueues())->toBe([NotificationChannel::MAIL->value => JobQueue::INTERACTIVE->value])
        ->and($mail->subject)->toBe('Your builder rank application has been approved')
        ->and($mail->introLines[0])->toBe('Your builder rank application has been approved and you\'ve been promoted to Planner');
});

it('emails the applicant the reason their application was declined', function () {
    $application = unsavedBuilderRankApplication(7, ['denied_reason' => 'The interior is unfinished']);
    $notification = new BuilderRankAppDeclinedNotification($application);

    $mail = $notification->toMail($application->account);

    expect($notification->via($application->account))->toBe([NotificationChannel::MAIL->value])
        ->and($mail->subject)->toBe('Your builder rank application was unsuccessful')
        ->and($mail->greeting)->toBe('Hi Applicant,')
        ->and($mail->introLines)->toContain('The interior is unfinished');
});

it('links the submission email to the applicant status page', function () {
    $application = unsavedBuilderRankApplication(7);
    $notification = new BuilderRankAppSubmittedNotification($application);

    $mail = $notification->toMail($application);

    expect($notification->via($application))->toBe([NotificationChannel::MAIL->value, NotificationChannel::DISCORD->value])
        ->and($mail->greeting)->toBe('Hi Applicant,')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_RANK_UP_STATUS, 7));
});

it('opens a Discord thread with a poll and a link to the review page', function () {
    $application = unsavedBuilderRankApplication(7, [
        'minecraft_alias' => 'BuilderAlias',
        'current_builder_rank' => 'Intern',
        'build_location' => 'Spawn',
        'build_description' => str_repeat('a', 600),
    ]);

    $message = (new BuilderRankAppSubmittedNotification($application))->toDiscord($application);

    expect($message->threadName)->toBe('BuilderAlias')
        ->and($message->poll->question)->toBe('Promote?')
        ->and($message->embeds[0]->url)->toBe(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, 7))
        ->and($message->embeds[0]->author->name)->toBe('BuilderAlias')
        ->and(collect($message->embeds[0]->fields)->pluck('value')->all())
        ->toBe(['Intern', 'Spawn', str_repeat('a', 500).'...']);
});

it('lists each open application with its age and review link in the reminder', function () {
    $this->freezeTime();
    $olderApplication = unsavedBuilderRankApplication(3, [
        'minecraft_alias' => 'OlderBuilder',
        'created_at' => now()->subDays(9),
    ]);
    $newerApplication = unsavedBuilderRankApplication(4, [
        'minecraft_alias' => 'NewerBuilder',
        'created_at' => now()->subDays(2),
    ]);
    $notification = new BuilderRankAppReminderNotification(collect([$olderApplication, $newerApplication]));

    $message = $notification->toDiscord(null);

    expect($notification->via(null))->toBe([NotificationChannel::DISCORD->value])
        ->and($message->content)->toContain('The following applications are still open')
        ->and($message->embeds)->toHaveCount(2)
        ->and($message->embeds[0]->author->name)->toBe('OlderBuilder')
        ->and($message->embeds[0]->fields[0]->value)->toBe('1 week ago')
        ->and($message->embeds[0]->fields[1]->value)->toBe(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, 3))
        ->and($message->embeds[1]->author->name)->toBe('NewerBuilder')
        ->and($message->embeds[1]->fields[0]->value)->toBe('2 days ago');
});
