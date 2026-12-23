<?php

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportStatus;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportVisibility;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\PlayerReport;
use App\Models\Role;
use App\Notifications\PlayerReportCompletedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

function createPlayerReportReviewer(array $permissions): Account
{
    $account = Account::factory()->hasFinishedTotp()->create();
    $role = Role::factory()->staff()->create();

    $account->roles()->attach($role->id);
    $role->permissions()->createMany(
        array_map(fn (WebReviewPermission $permission): array => ['permission' => $permission->value], $permissions),
    );

    return $account;
}

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('forbids reviewers without the player report view permission', function () {
    $reviewer = createPlayerReportReviewer([WebReviewPermission::BAN_APPEALS_VIEW]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX))
        ->assertForbidden();
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report))
        ->assertForbidden();
});

it('lists attachments with download links and previews only for images', function () {
    config(['inertia.ssr.enabled' => false]);
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create();
    $document = $report->attachments()->create([
        'path' => 'player-reports/evidence.pdf',
        'original_name' => 'evidence.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 16,
    ]);
    $screenshot = $report->attachments()->create([
        'path' => 'player-reports/screenshot.webp',
        'original_name' => 'screenshot.webp',
        'mime_type' => 'image/webp',
        'file_size' => 16,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('report.attachments.0.name', 'evidence.pdf')
            ->where('report.attachments.0.url', route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD, [$report, $document]))
            ->where('report.attachments.0.preview_url', null)
            ->where('report.attachments.1.name', 'screenshot.webp')
            ->where('report.attachments.1.preview_url', route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW, [$report, $screenshot]))
        );
});

it('does not serve an attachment through a different report', function () {
    Storage::fake('player-reports');
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $visibleReport = PlayerReport::factory()->create();
    $otherReport = PlayerReport::factory()->create();
    Storage::disk('player-reports')->put('player-reports/other.png', 'image content');
    $otherAttachment = $otherReport->attachments()->create([
        'path' => 'player-reports/other.png',
        'original_name' => 'other.png',
        'mime_type' => 'image/png',
        'file_size' => 13,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD, [$visibleReport, $otherAttachment]))
        ->assertNotFound();
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW, [$visibleReport, $otherAttachment]))
        ->assertNotFound();
});

it('hides administrators-only reports from regular reviewers', function () {
    config(['inertia.ssr.enabled' => false]);

    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $standardReport = PlayerReport::factory()->create();
    $administratorsOnlyReport = PlayerReport::factory()->create([
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('PlayerReports/PlayerReportList')
            ->where('reports.total', 1)
            ->where('reports.data.0.id', $standardReport->id)
        );

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $administratorsOnlyReport))
        ->assertNotFound();

    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);

    $this->actingAs($administrator)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $administratorsOnlyReport))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('PlayerReports/PlayerReportShow')
            ->where('report.id', $administratorsOnlyReport->id)
        );
});

it('provides avatar details for assigned accounts', function () {
    config(['inertia.ssr.enabled' => false]);

    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $assignedAccount = Account::factory()->create(['username' => 'assigned-account']);
    $staffRole = Role::factory()->staff()->create();
    $assignedAccount->roles()->attach($staffRole->id);
    $player = MinecraftPlayer::factory()
        ->for($assignedAccount)
        ->create(['alias' => 'AssignedPlayer']);
    $report = PlayerReport::factory()->create();
    $report->assignees()->attach($assignedAccount->id, [
        'assigned_by_account_id' => $reviewer->id,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('report.assignees.0.id', $assignedAccount->id)
            ->where('report.assignees.0.name', 'assigned-account')
            ->where('report.assignees.0.alias', 'AssignedPlayer')
            ->where('report.assignees.0.uuid', $player->uuid)
            ->where('canAssignCurrentAccount', true)
        );
});

it('includes assigned user avatars in the report list', function () {
    config(['inertia.ssr.enabled' => false]);

    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $assignedAccount = Account::factory()->create(['username' => 'assigned-account']);
    $staffRole = Role::factory()->staff()->create();
    $assignedAccount->roles()->attach($staffRole->id);
    $player = MinecraftPlayer::factory()
        ->for($assignedAccount)
        ->create(['alias' => 'AssignedPlayer']);
    $report = PlayerReport::factory()->create();
    $report->assignees()->attach($assignedAccount->id, [
        'assigned_by_account_id' => $reviewer->id,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('reports.data.0.id', $report->id)
            ->where('reports.data.0.assignees.0.alias', 'AssignedPlayer')
            ->where('reports.data.0.assignees.0.uuid', $player->uuid)
        );
});

it('searches eligible accounts by linked player alias', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $eligibleAccount = Account::factory()->create(['username' => 'eligible-account']);
    $eligibleRole = Role::factory()->staff()->create();
    $eligibleAccount->roles()->attach($eligibleRole->id);
    $eligiblePlayer = MinecraftPlayer::factory()
        ->for($eligibleAccount)
        ->create(['alias' => 'CaseModerator']);

    $ineligibleAccount = Account::factory()->create();
    MinecraftPlayer::factory()->for($ineligibleAccount)->create(['alias' => 'CasePlayer']);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH, $report).'?search=Case')
        ->assertOk()
        ->assertExactJson([
            [
                'id' => $eligibleAccount->id,
                'name' => 'eligible-account',
                'alias' => 'CaseModerator',
                'uuid' => $eligiblePlayer->uuid,
            ],
        ]);
});

it('matches an underscore in the alias search literally', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $staffRole = Role::factory()->staff()->create();
    $underscoreAccount = Account::factory()->create();
    $underscoreAccount->roles()->attach($staffRole->id);
    MinecraftPlayer::factory()->for($underscoreAccount)->create(['alias' => 'Mod_One']);
    $lookalikeAccount = Account::factory()->create();
    $lookalikeAccount->roles()->attach($staffRole->id);
    MinecraftPlayer::factory()->for($lookalikeAccount)->create(['alias' => 'ModXOne']);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH, $report).'?search=Mod_One')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $underscoreAccount->id);
});

it('does not expose administrator-only account suggestions to staff', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create([
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
    ]);

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH, $report).'?search=Admin')
        ->assertNotFound();
});

it('requires assignment permission to search for accounts', function () {
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH, $report).'?search=Admin')
        ->assertForbidden();
});

it('requires a two-character account search', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNABLE_ACCOUNTS_SEARCH, $report).'?search=a')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['search']);
});

it('lets permitted staff assign reports and email an optional completion message', function () {
    Notification::fake();
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $otherStaff = Account::factory()->create();
    $otherStaffRole = Role::factory()->staff()->create();
    $otherStaff->roles()->attach($otherStaffRole->id);
    $report = PlayerReport::factory()->create([
        'reporter_email' => 'reporter@example.com',
    ]);

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE, $report), [
            'assignee_ids' => [$otherStaff->id],
        ])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->post(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_SELF, $report))
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->assertDatabaseHas('minecraft_player_report_assignments', [
        'player_report_id' => $report->id,
        'account_id' => $otherStaff->id,
        'assigned_by_account_id' => $reviewer->id,
    ]);
    $this->assertDatabaseHas('minecraft_player_report_assignments', [
        'player_report_id' => $report->id,
        'account_id' => $reviewer->id,
        'assigned_by_account_id' => $reviewer->id,
    ]);

    $this->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE, $report), [
        'completion_message' => 'We have reviewed your report and taken appropriate action.',
    ])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
        'status' => PlayerReportStatus::COMPLETED->value,
        'resolved_by_account_id' => $reviewer->id,
        'completion_message' => 'We have reviewed your report and taken appropriate action.',
    ]);
    expect($report->fresh()->status)->toBe(PlayerReportStatus::COMPLETED);
    Notification::assertSentOnDemand(
        PlayerReportCompletedNotification::class,
        fn (PlayerReportCompletedNotification $notification, array $channels, object $notifiable): bool => $notification->message === 'We have reviewed your report and taken appropriate action.'
            && $notifiable->routes[NotificationChannel::MAIL->value] === 'reporter@example.com',
    );
});

it('rejects assigning a report to an account without a staff role', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $nonStaff = Account::factory()->create();
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE, $report), [
            'assignee_ids' => [$nonStaff->id],
        ])
        ->assertSessionHasErrors(['assignee_ids.0']);

    $this->assertDatabaseCount('minecraft_player_report_assignments', 0);
});

it('restricts administrators-only reports to administrator assignees', function () {
    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);
    $reviewer = Account::factory()->create();
    $reviewerRole = Role::factory()->staff()->create();
    $reviewer->roles()->attach($reviewerRole->id);
    $report = PlayerReport::factory()->create([
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
    ]);

    $this->actingAs($administrator)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE, $report), [
            'assignee_ids' => [$reviewer->id],
        ])
        ->assertSessionHasErrors(['assignee_ids.0']);

    $this->assertDatabaseCount('minecraft_player_report_assignments', 0);
});

it('lets administrators change report visibility and removes ineligible assignees', function () {
    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);

    $staffAccount = Account::factory()->create();
    $staffRole = Role::factory()->staff()->create();
    $staffAccount->roles()->attach($staffRole->id);

    $report = PlayerReport::factory()->create();
    $report->assignees()->attach([
        $administrator->id => ['assigned_by_account_id' => $administrator->id],
        $staffAccount->id => ['assigned_by_account_id' => $administrator->id],
    ]);

    $this->actingAs($administrator)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE, $report), [
            'visibility' => PlayerReportVisibility::ADMINISTRATORS->value,
        ])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
        'visibility' => PlayerReportVisibility::ADMINISTRATORS->value,
    ]);
    $this->assertDatabaseHas('minecraft_player_report_assignments', [
        'player_report_id' => $report->id,
        'account_id' => $administrator->id,
    ]);
    $this->assertDatabaseMissing('minecraft_player_report_assignments', [
        'player_report_id' => $report->id,
        'account_id' => $staffAccount->id,
    ]);

    $this->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE, $report), [
        'visibility' => PlayerReportVisibility::STANDARD->value,
    ])->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
        'visibility' => PlayerReportVisibility::STANDARD->value,
    ]);

    $this->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE, $report), [
        'visibility' => 'all-staff',
    ])->assertSessionHasErrors(['visibility']);
});

it('does not let staff change report visibility', function () {
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_VISIBILITY_UPDATE, $report), [
            'visibility' => PlayerReportVisibility::ADMINISTRATORS->value,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
        'visibility' => PlayerReportVisibility::STANDARD->value,
    ]);
});

it('completes a report without emailing when no completion message is entered', function () {
    Notification::fake();
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create([
        'reporter_email' => 'reporter@example.com',
    ]);

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE, $report), [
            'completion_message' => '',
        ])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report));

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
        'status' => PlayerReportStatus::COMPLETED->value,
        'completion_message' => null,
    ]);
    Notification::assertNothingSent();
});

it('does not allow reviewers without update permission to assign reports', function () {
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_UPDATE, $report), [
            'assignee_ids' => [$reviewer->id],
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('minecraft_player_report_assignments', 0);
});

it('forbids staff from deleting player reports', function () {
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->delete(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_DESTROY, $report))
        ->assertForbidden();

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
    ]);
});

it('lets administrators delete reports and their evidence', function () {
    Storage::fake('player-reports');
    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);
    $report = PlayerReport::factory()->create();
    $report->assignees()->attach($administrator->id, [
        'assigned_by_account_id' => $administrator->id,
    ]);
    Storage::disk('player-reports')->put('player-reports/private-evidence.pdf', 'private evidence');
    $attachment = $report->attachments()->create([
        'path' => 'player-reports/private-evidence.pdf',
        'original_name' => 'private-evidence.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 16,
    ]);

    $this->actingAs($administrator)
        ->delete(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_DESTROY, $report))
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_INDEX));

    $this->assertDatabaseMissing('minecraft_player_reports', [
        'id' => $report->id,
    ]);
    $this->assertDatabaseMissing('minecraft_player_report_assignments', [
        'player_report_id' => $report->id,
    ]);
    $this->assertDatabaseMissing('minecraft_player_report_attachments', [
        'id' => $attachment->id,
    ]);
    Storage::disk('player-reports')->assertMissing($attachment->path);
});

it('keeps a report and its evidence when attachments cannot be removed from storage', function () {
    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);
    $report = PlayerReport::factory()->create();
    $attachment = $report->attachments()->create([
        'path' => 'player-reports/private-evidence.pdf',
        'original_name' => 'private-evidence.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 16,
    ]);
    $disk = Mockery::mock();
    $disk->shouldReceive('delete')->once()->with([$attachment->path])->andReturnFalse();
    Storage::shouldReceive('disk')->with('player-reports')->andReturn($disk);

    $this->actingAs($administrator)
        ->delete(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_DESTROY, $report))
        ->assertServerError();

    $this->assertDatabaseHas('minecraft_player_reports', [
        'id' => $report->id,
    ]);
    $this->assertDatabaseHas('minecraft_player_report_attachments', [
        'id' => $attachment->id,
    ]);
});

it('does not serve administrators-only attachments to regular reviewers', function () {
    Storage::fake('player-reports');
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create([
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
    ]);
    Storage::disk('player-reports')->put('player-reports/evidence.pdf', 'private evidence');
    $attachment = $report->attachments()->create([
        'path' => 'player-reports/evidence.pdf',
        'original_name' => 'evidence.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 16,
    ]);
    Storage::disk('player-reports')->put('player-reports/evidence.png', 'image content');
    $imageAttachment = $report->attachments()->create([
        'path' => 'player-reports/evidence.png',
        'original_name' => 'evidence.png',
        'mime_type' => 'image/png',
        'file_size' => 13,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD, [$report, $attachment]))
        ->assertNotFound();
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW, [$report, $imageAttachment]))
        ->assertNotFound();

    Storage::disk('player-reports')->assertExists($attachment->path);

    $administrator = Account::factory()->hasFinishedTotp()->create();
    $administratorRole = Role::factory()->create([
        'is_admin' => true,
        'role_type' => 'staff',
    ]);
    $administrator->roles()->attach($administratorRole->id);

    $this->actingAs($administrator)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_DOWNLOAD, [$report, $attachment]))
        ->assertOk()
        ->assertDownload('evidence.pdf');
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW, [$report, $imageAttachment]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ATTACHMENTS_PREVIEW, [$report, $attachment]))
        ->assertNotFound();
});

it('escapes report content in completion emails', function () {
    $html = (string) (new PlayerReportCompletedNotification(
        reportId: 42,
        reportSubject: '<script>alert(1)</script>',
        message: '<img src=x onerror=alert(1)>',
    ))->toMail(new AnonymousNotifiable)->render();

    expect($html)
        ->toContain('&lt;script&gt;')
        ->toContain('&lt;img')
        ->not->toContain('<script>')
        ->not->toContain('<img src=x onerror=alert(1)>');
});

it('refuses to complete a report that is already completed', function () {
    Notification::fake();
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create([
        'status' => PlayerReportStatus::COMPLETED,
        'completion_message' => 'Original outcome',
    ]);

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE, $report), [
            'completion_message' => 'Second outcome',
        ])
        ->assertSessionHasErrors(['status' => 'This report has already been completed.']);

    $this->post(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_SELF, $report))
        ->assertSessionHasErrors(['status' => 'This report has already been completed.']);

    expect($report->fresh()->completion_message)->toBe('Original outcome');
    $this->assertDatabaseCount('minecraft_player_report_assignments', 0);
    Notification::assertNothingSent();
});

it('rejects a completion message over 5000 characters', function () {
    Notification::fake();
    $reviewer = createPlayerReportReviewer([
        WebReviewPermission::PLAYER_REPORTS_VIEW,
        WebReviewPermission::PLAYER_REPORTS_UPDATE,
    ]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE, $report), [
            'completion_message' => str_repeat('a', 5001),
        ])
        ->assertSessionHasErrors(['completion_message' => 'The completion message may not be greater than 5000 characters.']);

    expect($report->fresh()->status)->toBe(PlayerReportStatus::OPEN);
    Notification::assertNothingSent();
});

it('forbids completing a report without the update permission', function () {
    $reviewer = createPlayerReportReviewer([WebReviewPermission::PLAYER_REPORTS_VIEW]);
    $report = PlayerReport::factory()->create();

    $this->actingAs($reviewer)
        ->put(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_COMPLETE, $report))
        ->assertForbidden();

    expect($report->fresh()->status)->toBe(PlayerReportStatus::OPEN);
});

it('forbids self-assignment by a reviewer who is not on the staff team', function () {
    $architect = Account::factory()->hasFinishedTotp()->create();
    $buildRole = Role::factory()->architect()->create();
    $buildRole->permissions()->createMany([
        ['permission' => WebReviewPermission::PLAYER_REPORTS_VIEW->value],
        ['permission' => WebReviewPermission::PLAYER_REPORTS_UPDATE->value],
    ]);
    $architect->roles()->attach($buildRole->id);
    $report = PlayerReport::factory()->create();

    $this->actingAs($architect)
        ->post(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_ASSIGNEES_SELF, $report))
        ->assertForbidden();

    $this->assertDatabaseCount('minecraft_player_report_assignments', 0);
});

it('hides reporter emails from staff without email permission', function (array $permissions, string $email, string $contact) {
    config(['inertia.ssr.enabled' => false]);
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::PLAYER_REPORTS_VIEW->value, ...$permissions]);
    $report = PlayerReport::factory()->create([
        'reporter_email' => 'steve@example.test',
        'reporter_contact' => 'Email steve@example.test',
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_PLAYER_REPORTS_SHOW, $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('report.reporter_email', $email)
            ->where('report.reporter_contact', $contact)
        );
})->with([
    'with permission' => [[WebManagePermission::ACCOUNTS_VIEW_EMAIL->value], 'steve@example.test', 'Email steve@example.test'],
    'without permission' => [[], 's****@example.test', 'Email s****@example.test'],
]);
