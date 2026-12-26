<?php

use App\Domains\MinecraftBuilderRankApplications\Authorization\BuilderRankDiscussionViewRule;
use App\Domains\Permissions\WebReviewPermission;
use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\StaffApplications\Authorization\StaffApplicationDiscussionViewRule;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\PlayerReport;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

/**
 * @return array<string, array{class-string<BuilderRankApplication|StaffApplication>, WebReviewPermission, WebReviewPermission}>
 */
function reviewDiscussionSubjects(): array
{
    return [
        'builder rank application' => [
            BuilderRankApplication::class,
            WebReviewPermission::BUILD_RANK_APPS_VIEW,
            WebReviewPermission::STAFF_APPS_VIEW,
        ],
        'staff application' => [
            StaffApplication::class,
            WebReviewPermission::STAFF_APPS_VIEW,
            WebReviewPermission::BUILD_RANK_APPS_VIEW,
        ],
    ];
}

dataset('review discussion subjects', reviewDiscussionSubjects());

it('lets a reviewer with the subject\'s view permission see the discussion', function (string $subjectClass, WebReviewPermission $viewPermission) {
    $reviewer = $this->createStaffAccountWithPermissions([$viewPermission->value]);
    $subject = $subjectClass::factory()->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($reviewer, $subject))->toBeTrue();
})->with('review discussion subjects');

it('hides the discussion from a reviewer who only holds another queue\'s view permission', function (string $subjectClass, WebReviewPermission $viewPermission, WebReviewPermission $otherPermission) {
    $reviewer = $this->createStaffAccountWithPermissions([
        $otherPermission->value,
        WebReviewPermission::BUILD_RANK_APPS_DECIDE->value,
        WebReviewPermission::STAFF_APPS_DECIDE->value,
    ]);
    $subject = $subjectClass::factory()->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($reviewer, $subject))->toBeFalse();
})->with('review discussion subjects');

it('hides the discussion from an account without review permissions', function (string $subjectClass) {
    $member = Account::factory()->create();
    $subject = $subjectClass::factory()->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($member, $subject))->toBeFalse();
})->with('review discussion subjects');

it('lets an administrator see another applicant\'s discussion', function (string $subjectClass) {
    $subject = $subjectClass::factory()->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($this->adminAccount(), $subject))->toBeTrue();
})->with('review discussion subjects');

it('hides the discussion from the applicant even when they are an administrator', function (string $subjectClass) {
    $admin = $this->adminAccount();
    $subject = $subjectClass::factory()->for($admin)->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($admin, $subject))->toBeFalse();
})->with('review discussion subjects');

it('denies discussions of subjects without a registered view rule', function () {
    $report = PlayerReport::factory()->create();

    expect(app(ReviewDiscussionAccess::class)->canViewSubject($this->adminAccount(), $report))->toBeFalse();
});

it('authorizes a discussion through its subject', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $discussion = ReviewDiscussion::factory()->forDiscussable(StaffApplication::factory()->create())->create();
    $otherDiscussion = ReviewDiscussion::factory()->forDiscussable(BuilderRankApplication::factory()->create())->create();

    expect(app(ReviewDiscussionAccess::class)->canView($reviewer, $discussion))->toBeTrue()
        ->and(app(ReviewDiscussionAccess::class)->canView($reviewer, $otherDiscussion))->toBeFalse();
});

it('denies a discussion whose subject no longer exists', function () {
    $application = StaffApplication::factory()->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->create();
    $application->delete();

    expect(app(ReviewDiscussionAccess::class)->canView($this->adminAccount(), $discussion->refresh()))->toBeFalse();
});

it('refuses subjects of a different type in each view rule', function () {
    $admin = $this->adminAccount();

    expect(app(BuilderRankDiscussionViewRule::class)->canView($admin, StaffApplication::factory()->create()))->toBeFalse()
        ->and(app(StaffApplicationDiscussionViewRule::class)->canView($admin, BuilderRankApplication::factory()->create()))->toBeFalse();
});
