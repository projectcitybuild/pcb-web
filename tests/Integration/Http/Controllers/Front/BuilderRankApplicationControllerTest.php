<?php

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftBuilderRankApplications\Data\BuilderRank;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\MinecraftPlayer;
use App\Models\ReviewDiscussion;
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
function builderRankAnswers(array $overrides = []): array
{
    return array_merge([
        'minecraft_username' => 'BuilderAlias',
        'current_builder_rank' => BuilderRank::INTERN->value,
        'build_location' => 'x: 100, z: -200 in the creative world',
        'build_description' => 'A medieval castle with a working drawbridge.',
        'additional_notes' => 'Built over two weeks.',
    ], $overrides);
}

describe('create', function () {
    it('redirects guests to the login page', function () {
        $this->get(route(RoutesWebFront::FRONT_RANK_UP))
            ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
    });

    it('prefills the applicant\'s linked Minecraft username', function () {
        $account = Account::factory()->create();
        MinecraftPlayer::factory()->for($account)->create(['alias' => 'LinkedBuilder']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP))
            ->assertOk()
            ->assertSee('value="LinkedBuilder"', false);
    });

    it('sends an applicant with an application under review to its status page', function () {
        $account = Account::factory()->create();
        BuilderRankApplication::factory()->for($account)->approved()->create();
        $pendingApplication = BuilderRankApplication::factory()->for($account)->create();

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP))
            ->assertRedirect(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $pendingApplication->id));
    });

    it('keeps the chosen builder rank selected after a failed submission', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->from(route(RoutesWebFront::FRONT_RANK_UP))
            ->followingRedirects()
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), builderRankAnswers([
                'current_builder_rank' => (string) BuilderRank::BUILDER->value,
                'build_location' => '',
            ]))
            ->assertOk()
            ->assertSee('<option value="'.BuilderRank::BUILDER->value.'" selected>', false);
    });

    it('shows the form again once every previous application is closed', function () {
        $account = Account::factory()->create();
        BuilderRankApplication::factory()->for($account)->denied()->create();

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP))
            ->assertOk()
            ->assertSee('name="build_description"', false);
    });
});

describe('store', function () {
    it('records the application, opens a review discussion and notifies the applicant and architects', function () {
        $this->freezeSecond();
        $account = Account::factory()->create();

        $response = $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), builderRankAnswers());

        $application = BuilderRankApplication::sole();
        $response->assertRedirect(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application->id));
        expect($application->account_id)->toBe($account->id)
            ->and($application->minecraft_alias)->toBe('BuilderAlias')
            ->and($application->current_builder_rank)->toBe('Intern')
            ->and($application->build_location)->toBe('x: 100, z: -200 in the creative world')
            ->and($application->build_description)->toBe('A medieval castle with a working drawbridge.')
            ->and($application->additional_notes)->toBe('Built over two weeks.')
            ->and($application->status)->toBe(ApplicationStatus::PENDING)
            ->and($application->next_reminder_at->equalTo(now()->addWeek()))->toBeTrue()
            ->and($application->reviewDiscussions()->purpose(ReviewDiscussion::PURPOSE_REVIEW)->count())->toBe(1);

        Notification::assertSentTo(
            $application,
            BuilderRankAppSubmittedNotification::class,
            fn (BuilderRankAppSubmittedNotification $notification, array $channels): bool => $channels === [
                NotificationChannel::MAIL->value,
                NotificationChannel::DISCORD->value,
            ],
        );
    });

    it('accepts an application without additional notes', function (array $answers) {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), $answers)
            ->assertRedirect(route(RoutesWebFront::FRONT_RANK_UP_STATUS, BuilderRankApplication::sole()));

        expect(BuilderRankApplication::sole()->additional_notes)->toBeNull();
    })->with([
        'empty notes' => [builderRankAnswers(['additional_notes' => ''])],
        'notes left out' => [array_diff_key(builderRankAnswers(), ['additional_notes' => true])],
    ]);

    it('rejects an incomplete application without creating a record', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), [])
            ->assertSessionHasErrors([
                'minecraft_username' => 'The minecraft username field is required.',
                'current_builder_rank' => 'The current builder rank field is required.',
                'build_location' => 'The build location field is required.',
                'build_description' => 'The build description field is required.',
            ]);

        expect(BuilderRankApplication::count())->toBe(0);
        Notification::assertNothingSent();
    });

    it('rejects a builder rank that is not offered', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), builderRankAnswers(['current_builder_rank' => 99]))
            ->assertSessionHasErrors(['current_builder_rank' => 'The selected current builder rank is invalid.']);

        expect(BuilderRankApplication::count())->toBe(0);
    });

    it('refuses a second application while one is under review', function () {
        $account = Account::factory()->create();
        $pendingApplication = BuilderRankApplication::factory()->for($account)->create();

        $this->actingAs($account)
            ->from(route(RoutesWebFront::FRONT_RANK_UP))
            ->followingRedirects()
            ->post(route(RoutesWebFront::FRONT_RANK_UP_SUBMIT), builderRankAnswers())
            ->assertOk()
            ->assertSeeText('Track the review of your build rank application.')
            ->assertSeeText('You cannot submit another application while you have another application under review');

        expect(BuilderRankApplication::sole()->is($pendingApplication))->toBeTrue();
        Notification::assertNothingSent();
    });
});

describe('show', function () {
    it('shows the applicant their submission and the denial reason', function () {
        $account = Account::factory()->create();
        $application = BuilderRankApplication::factory()->for($account)->denied()->create([
            'build_description' => 'A floating island',
            'denied_reason' => 'Please add more detail to the interior',
        ]);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
            ->assertOk()
            ->assertSeeText('A floating island')
            ->assertSeeText('Application unsuccessful')
            ->assertSeeText('Please add more detail to the interior');
    });

    it('says no feedback was left when a denial has no reason', function () {
        $account = Account::factory()->create();
        $application = BuilderRankApplication::factory()->for($account)->denied()->create(['denied_reason' => null]);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
            ->assertOk()
            ->assertSeeText('The council did not leave any feedback.')
            ->assertDontSeeText('Test');
    });

    it('escapes the applicant\'s answers', function () {
        $account = Account::factory()->create();
        $application = BuilderRankApplication::factory()->for($account)->create([
            'build_description' => '<script>alert(1)</script>',
        ]);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    });

    it('lets builder rank reviewers view another applicant\'s status page', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
        $application = BuilderRankApplication::factory()->create(['build_description' => 'A tall lighthouse']);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
            ->assertOk()
            ->assertSeeText('A tall lighthouse');
    });

    it('forbids other accounts from viewing the status page', function () {
        $otherAccount = Account::factory()->create();
        $application = BuilderRankApplication::factory()->create();

        $this->actingAs($otherAccount)
            ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
            ->assertForbidden();
    });
});
