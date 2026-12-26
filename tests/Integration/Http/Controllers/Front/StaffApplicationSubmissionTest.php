<?php

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Domains\StaffApplications\Notifications\StaffAppSubmittedNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\ExternalAccount;
use App\Models\MinecraftPlayer;
use App\Models\StaffApplication;
use Illuminate\Support\Facades\Notification;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function staffApplicationAnswers(array $overrides = []): array
{
    return array_merge([
        'minecraft_username' => 'Applicant',
        'discord_username' => 'applicant',
        'real_name' => 'Alex Smith',
        'age' => 19,
        'pronouns' => 'They/Them',
        'services_used' => ['minecraft', 'discord'],
        'country' => 'Australia',
        'timezone' => '+10:00 (Australia (eastern))',
        'has_been_banned' => '0',
        'recommended_by' => 'A staff member',
        'team' => 'events',
        'motivation' => 'I would like to run weekly build contests.',
        'additional_information' => 'Nothing else.',
        'other_server_positions' => 'None',
        'agreement' => '1',
    ], $overrides);
}

it('requires an account to apply', function () {
    $this->get(route(RoutesWebFront::FRONT_STAFF_APPLY))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('prefills the applicant\'s linked Minecraft and Discord usernames', function () {
    $account = Account::factory()->create();
    MinecraftPlayer::factory()->for($account)->create(['alias' => 'LinkedAlias']);
    ExternalAccount::factory()->for($account)->create([
        'provider' => ExternalAccount::PROVIDER_DISCORD,
        'username' => 'linked_discord',
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY))
        ->assertOk()
        ->assertSee('value="LinkedAlias"', false)
        ->assertSee('value="linked_discord"', false);
});

it('records the application and notifies the applicant and staff forum', function () {
    $account = Account::factory()->create();

    $response = $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers());

    $application = StaffApplication::sole();
    $response->assertRedirect(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application));
    expect($application->account_id)->toBe($account->id)
        ->and($application->status)->toBe(StaffApplicationStatus::PENDING)
        ->and($application->team)->toBe(StaffTeam::EVENTS)
        ->and($application->services_used)->toBe(['minecraft', 'discord'])
        ->and($application->has_been_banned)->toBeFalse()
        ->and($application->reviewDiscussions()->count())->toBe(1);
    Notification::assertSentTo($application, StaffAppSubmittedNotification::class);
});

it('requires an explanation only from applicants who have been banned', function () {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers(['has_been_banned' => '1']))
        ->assertSessionHasErrors(['ban_explanation' => 'The ban explanation field is required.']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers([
            'has_been_banned' => '0',
            'ban_explanation' => 'Should be discarded',
        ]))
        ->assertSessionHasNoErrors();

    expect(StaffApplication::sole()->ban_explanation)->toBeNull();
});

it('stores the explanation from an applicant who has been banned', function () {
    $this->actingAs(Account::factory()->create())
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers([
            'has_been_banned' => '1',
            'ban_explanation' => 'Griefing in 2020, appealed successfully.',
        ]))
        ->assertSessionHasNoErrors();

    expect(StaffApplication::sole())
        ->has_been_banned->toBeTrue()
        ->ban_explanation->toBe('Griefing in 2020, appealed successfully.');
});

it('stores self-described pronouns when other is chosen', function () {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers(['pronouns' => 'other']))
        ->assertSessionHasErrors(['pronouns_other' => 'The pronouns field is required.']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers([
            'pronouns' => 'other',
            'pronouns_other' => 'Xe/Xem',
        ]))
        ->assertSessionHasNoErrors();

    expect(StaffApplication::sole()->pronouns)->toBe('Xe/Xem');
});

it('names every missing answer using the form\'s labels', function () {
    $this->actingAs(Account::factory()->create())
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), [])
        ->assertSessionHasErrors([
            'minecraft_username' => 'The minecraft username field is required.',
            'age' => 'The age field is required.',
            'services_used' => 'The PCB services field is required.',
            'has_been_banned' => 'The ban history field is required.',
            'other_server_positions' => 'The disclosure field is required.',
            'agreement' => 'The agreement must be accepted.',
        ]);

    expect(StaffApplication::count())->toBe(0);
    Notification::assertNothingSent();
});

it('rejects answers outside the offered options and an unaccepted agreement', function () {
    $this->actingAs(Account::factory()->create())
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers([
            'services_used' => ['forums'],
            'country' => 'Atlantis',
            'timezone' => '+14:00',
            'team' => 'management',
            'agreement' => null,
        ]))
        ->assertSessionHasErrors(['services_used.0', 'country', 'timezone', 'team', 'agreement']);

    expect(StaffApplication::count())->toBe(0);
});

it('allows only one application under review at a time', function () {
    $account = Account::factory()->create();
    $pendingApplication = StaffApplication::factory()->for($account)->create();

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY))
        ->assertRedirect(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $pendingApplication));

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers())
        ->assertSessionHasErrors('error');

    expect(StaffApplication::count())->toBe(1);
});

it('allows a new application once the previous one is closed', function () {
    $account = Account::factory()->create();
    StaffApplication::factory()->for($account)->denied()->create();

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT), staffApplicationAnswers())
        ->assertSessionHasNoErrors();

    expect(StaffApplication::count())->toBe(2);
});

it('shows the status page only to the applicant and staff application reviewers', function () {
    $application = StaffApplication::factory()->denied()->create(['denied_reason' => 'Not enough experience yet']);
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);

    $this->actingAs($application->account)
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application))
        ->assertOk()
        ->assertSeeText('Not enough experience yet');

    $this->actingAs($reviewer)
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application))
        ->assertOk();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application))
        ->assertForbidden();
});

it('shows the applicant every answer they submitted', function () {
    $application = StaffApplication::factory()->create([
        'minecraft_alias' => 'ApplicantAlias',
        'discord_username' => 'applicant_discord',
        'real_name' => 'Alex Smith',
        'age' => 19,
        'pronouns' => 'Xe/Xem',
        'services_used' => ['minecraft', 'website'],
        'country' => 'New Zealand',
        'timezone' => '+12:00 (New Zealand)',
        'has_been_banned' => true,
        'ban_explanation' => 'Banned for spam in 2021',
        'recommended_by' => 'SomeModerator',
        'team' => StaffTeam::TECHNICAL,
        'motivation' => 'I enjoy fixing plugins',
        'additional_information' => 'Available on weekends',
        'other_server_positions' => 'Admin on a small SMP',
    ]);

    $this->actingAs($application->account)
        ->get(route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application))
        ->assertOk()
        ->assertSeeTextInOrder([
            'ApplicantAlias',
            'applicant_discord',
            'Alex Smith',
            '19',
            'Xe/Xem',
            'Minecraft (in-game), Website',
            'New Zealand',
            '+12:00 (New Zealand)',
            'Yes',
            'Banned for spam in 2021',
            'SomeModerator',
            'Technical',
            'I enjoy fixing plugins',
            'Available on weekends',
            'Admin on a small SMP',
        ]);
});
