<?php

use App\Core\Utilities\Redact;
use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBanAppeals\Notifications\BanAppealUpdatedNotification;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

function banAppealUpdateRoute(BanAppeal $banAppeal): string
{
    return route(RoutesWebAdmin::REVIEW_BAN_APPEALS->value.'.update', $banAppeal);
}

function deciderWithLinkedPlayer(array $permissions): Account
{
    $decider = test()->createStaffAccountWithPermissions($permissions);
    MinecraftPlayer::factory()->for($decider)->create(['alias' => 'DecidingStaff']);

    return $decider;
}

function appealForActiveBan(): BanAppeal
{
    $ban = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory())
        ->create();

    return BanAppeal::factory()->create(['game_ban_id' => $ban->id]);
}

describe('index and show', function () {
    it('redirects guests to the login page', function () {
        $banAppeal = BanAppeal::factory()->create();

        $this->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal))
            ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
    });

    it('forbids reviewers without the ban appeal view permission', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
        $banAppeal = BanAppeal::factory()->create();

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX))
            ->assertForbidden();
        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal))
            ->assertForbidden();
    });

    it('renders loaded ban appeal data and a redacted linked account', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $account = Account::factory()->create(['email' => 'private@example.com']);
        $banAppeal = BanAppeal::factory()->for($account)->create([
            'email' => 'appellant@example.test',
            'created_at' => '2025-01-02 03:04:05',
            'decided_at' => null,
        ]);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BanAppeals/BanAppealShow')
                ->where('banAppeal.id', $banAppeal->id)
                ->where('banAppeal.account.email', Redact::email('private@example.com'))
                ->where('banAppeal.email', Redact::email('appellant@example.test'))
                ->where('banAppeal.game_player_ban', null)
                ->where('banAppeal.decider_player', null)
                ->where('banAppeal.created_at', '2025-01-02T03:04:05.000000Z')
                ->etc()
            );
    });

    it('shows the linked account email to reviewers who may view emails', function () {
        $reviewer = $this->createStaffAccountWithPermissions([
            WebReviewPermission::BAN_APPEALS_VIEW->value,
            WebManagePermission::ACCOUNTS_VIEW_EMAIL->value,
        ]);
        $account = Account::factory()->create(['email' => 'private@example.com']);
        $banAppeal = BanAppeal::factory()->for($account)->create(['email' => 'appellant@example.test']);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('banAppeal.account.email', 'private@example.com')
                ->where('banAppeal.email', 'appellant@example.test')
                ->etc()
            );
    });

    it('renders a typed nested player ban and its loaded players', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $bannedPlayer = MinecraftPlayer::factory()->create();
        $bannerPlayer = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()
            ->bannedPlayer($bannedPlayer)
            ->bannedBy($bannerPlayer)
            ->create(['reason' => 'Griefing']);
        $appeal = BanAppeal::factory()->create(['game_ban_id' => $ban->id]);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $appeal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BanAppeals/BanAppealShow')
                ->where('banAppeal.game_player_ban.id', $ban->id)
                ->where('banAppeal.game_player_ban.reason', 'Griefing')
                ->where('banAppeal.game_player_ban.banned_player.id', $bannedPlayer->id)
                ->where('banAppeal.game_player_ban.banner_player.id', $bannerPlayer->id)
                ->where('banAppeal.status', 'pending')
            );
    });

    it('resolves deferred ban appeal data through the page DTO', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $player = MinecraftPlayer::factory()->create(['alias' => 'ContractPlayer']);
        $ban = GamePlayerBan::factory()->bannedPlayer($player)->create();
        $appeal = BanAppeal::factory()->create([
            'game_ban_id' => $ban->id,
            'unban_reason' => 'I have appealed this ban.',
        ]);
        $version = $this->actingAs($reviewer)
            ->withHeader('X-Inertia', 'true')
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX))
            ->headers->get('X-Inertia-Version');

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $version,
            'X-Inertia-Partial-Component' => 'BanAppeals/BanAppealList',
            'X-Inertia-Partial-Data' => 'banAppeals',
        ])
            ->get(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX))
            ->assertOk()
            ->assertJsonPath('component', 'BanAppeals/BanAppealList')
            ->assertJsonPath('props.banAppeals.data.0.id', $appeal->id)
            ->assertJsonPath('props.banAppeals.data.0.unban_reason', 'I have appealed this ban.')
            ->assertJsonPath('props.banAppeals.data.0.game_player_ban.banned_player.alias', 'ContractPlayer');
    });

    it('filters ban appeals to open or completed appeals', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $pendingAppeal = BanAppeal::factory()->create();
        $deniedAppeal = BanAppeal::factory()->denied()->create();

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX, ['status' => 'open']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingAppeal->id);

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX, ['status' => 'completed']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $deniedAppeal->id);
    });

    it('hides appellant emails in the json list from reviewers who may not view emails', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        BanAppeal::factory()->create(['email' => 'appellant@example.test']);

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX))
            ->assertOk()
            ->assertJsonPath('data.0.email', Redact::email('appellant@example.test'))
            ->assertDontSee('appellant@example.test');
    });

    it('lists pending appeals before decided appeals, newest first within each group', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $newestDenied = BanAppeal::factory()->denied()->create(['created_at' => '2025-03-01 00:00:00']);
        $olderPending = BanAppeal::factory()->create(['created_at' => '2025-01-01 00:00:00']);
        $newerPending = BanAppeal::factory()->create(['created_at' => '2025-02-01 00:00:00']);
        $olderUnbanned = BanAppeal::factory()->unbanned()->create(['created_at' => '2024-12-01 00:00:00']);

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_INDEX))
            ->assertOk()
            ->assertJsonPath('data.*.id', [
                $newerPending->id,
                $olderPending->id,
                $newestDenied->id,
                $olderUnbanned->id,
            ]);
    });
});

describe('update', function () {
    beforeEach(function () {
        Notification::fake();
        config(['audit.console' => true]);
    });

    it('forbids reviewers without the decide permission before validating their input', function () {
        $reviewer = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($reviewer)
            ->put(banAppealUpdateRoute($banAppeal), [])
            ->assertForbidden();
    });

    it('forbids reviewers without the decide permission', function () {
        $reviewer = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_VIEW->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($reviewer)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Unbanning',
                'status' => BanAppealStatus::ACCEPTED_UNBAN->value,
            ])
            ->assertForbidden();

        expect($banAppeal->refresh()->status)->toBe(BanAppealStatus::PENDING)
            ->and($banAppeal->gamePlayerBan->unbanned_at)->toBeNull();
        Notification::assertNothingSent();
    });

    it('requires a decision note and a status', function () {
        $decider = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [])
            ->assertSessionHasErrors([
                'decision_note' => 'The decision note field is required.',
                'status' => 'The status field is required.',
            ]);

        expect($banAppeal->refresh()->status)->toBe(BanAppealStatus::PENDING);
        Notification::assertNothingSent();
    });

    it('rejects statuses that are not decisions', function (BanAppealStatus $status) {
        $decider = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Some note',
                'status' => $status->value,
            ])
            ->assertSessionHasErrors(['status' => 'The selected status is invalid.']);

        expect($banAppeal->refresh()->status)->toBe(BanAppealStatus::PENDING);
    })->with([
        'pending' => [BanAppealStatus::PENDING],
        'tempban' => [BanAppealStatus::ACCEPTED_TEMPBAN],
    ]);

    it('requires the decider to have a linked Minecraft account', function () {
        $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Unbanning',
                'status' => BanAppealStatus::ACCEPTED_UNBAN->value,
            ])
            ->assertSessionHasErrors(['error' => 'You must have a linked Minecraft account.']);

        expect($banAppeal->refresh()->status)->toBe(BanAppealStatus::PENDING)
            ->and($banAppeal->gamePlayerBan->unbanned_at)->toBeNull();
        Notification::assertNothingSent();
    });

    it('accepts an appeal, unbans the player, and notifies the appellant', function () {
        $this->travelTo('2025-06-01 12:00:00');
        $decider = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $deciderPlayer = $decider->minecraftAccount()->first();
        $banAppeal = appealForActiveBan();

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Welcome back',
                'status' => BanAppealStatus::ACCEPTED_UNBAN->value,
            ])
            ->assertRedirect(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal))
            ->assertSessionHas('success', 'Ban appeal updated and closed');

        $this->assertDatabaseHas(BanAppeal::class, [
            'id' => $banAppeal->id,
            'status' => BanAppealStatus::ACCEPTED_UNBAN->value,
            'decision_note' => 'Welcome back',
            'decider_player_minecraft_id' => $deciderPlayer->id,
            'decided_at' => '2025-06-01 12:00:00',
        ]);
        $this->assertDatabaseHas(GamePlayerBan::class, [
            'id' => $banAppeal->game_ban_id,
            'unbanned_at' => '2025-06-01 12:00:00',
            'unbanner_player_id' => $deciderPlayer->id,
            'unban_type' => UnbanType::APPEALED->value,
        ]);
        $this->assertDatabaseHas('audits', [
            'auditable_type' => $banAppeal->getMorphClass(),
            'auditable_id' => $banAppeal->id,
            'event' => 'unbanned',
            'user_id' => $decider->id,
        ]);
        Notification::assertSentTo(
            $banAppeal,
            BanAppealUpdatedNotification::class,
            function (BanAppealUpdatedNotification $notification) use ($banAppeal): bool {
                $actionUrl = $notification->toMail($banAppeal)->actionUrl;

                return str_starts_with($actionUrl, route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal).'?')
                    && str_contains($actionUrl, 'signature=');
            },
        );
    });

    it('denies an appeal and keeps the player banned', function () {
        $this->travelTo('2025-06-01 12:00:00');
        $decider = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $banAppeal = appealForActiveBan();

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Ban stands',
                'status' => BanAppealStatus::DENIED->value,
            ])
            ->assertRedirect(route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal));

        $this->assertDatabaseHas(BanAppeal::class, [
            'id' => $banAppeal->id,
            'status' => BanAppealStatus::DENIED->value,
            'decision_note' => 'Ban stands',
            'decided_at' => '2025-06-01 12:00:00',
        ]);
        $this->assertDatabaseHas(GamePlayerBan::class, [
            'id' => $banAppeal->game_ban_id,
            'unbanned_at' => null,
            'unban_type' => null,
        ]);
        $this->assertDatabaseHas('audits', [
            'auditable_id' => $banAppeal->id,
            'event' => 'denied',
        ]);
        Notification::assertSentTo($banAppeal, BanAppealUpdatedNotification::class);
    });

    it('refuses to change an appeal that was already decided', function () {
        $decider = deciderWithLinkedPlayer([WebReviewPermission::BAN_APPEALS_DECIDE->value]);
        $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
        $banAppeal = BanAppeal::factory()->denied()->create([
            'game_ban_id' => $ban->id,
            'decision_note' => 'Original decision',
        ]);

        $this->actingAs($decider)
            ->put(banAppealUpdateRoute($banAppeal), [
                'decision_note' => 'Changed our minds',
                'status' => BanAppealStatus::ACCEPTED_UNBAN->value,
            ])
            ->assertSessionHasErrors(['error' => 'This appeal has already been decided.']);

        expect($banAppeal->refresh())
            ->status->toBe(BanAppealStatus::DENIED)
            ->decision_note->toBe('Original decision');
        expect($ban->refresh()->unbanned_at)->toBeNull();
        Notification::assertNothingSent();
    });
});
