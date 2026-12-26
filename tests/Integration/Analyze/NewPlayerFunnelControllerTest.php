<?php

use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\MinecraftVote;
use App\Models\Payment;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->travelTo('2026-07-15 12:00:00');

    $this->playerJoining = function (string $joinedAt, ?string $returnedAt = null, ?Account $account = null): MinecraftPlayer {
        $player = MinecraftPlayer::factory()->create(['created_at' => $joinedAt, 'account_id' => $account?->id]);
        foreach (array_filter([$joinedAt, $returnedAt]) as $startsAt) {
            MinecraftPlayerSession::create(['player_id' => $player->id, 'seconds' => 60, 'starts_at' => $startsAt, 'ends_at' => $startsAt]);
        }

        return $player;
    };
    $this->assertSteps = fn (array $reached, array $players) => $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::ANALYZE_NEW_PLAYERS, ['from' => '2026-07-01', 'to' => '2026-07-07']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('NewPlayers/NewPlayerFunnel')
            ->where('steps', fn ($steps): bool => collect($steps)->pluck('step')->all() === ['joined', 'returned', 'linked_account', 'set_home', 'voted', 'paid']
                && collect($steps)->pluck('reached')->all() === $reached
                && collect($steps)->pluck('players')->all() === $players)
        );
});

it('is only for staff with the analyze permission', function (string $permission, int $status) {
    $staff = $this->createStaffAccountWithPermissions([$permission]);

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::ANALYZE_NEW_PLAYERS))
        ->assertStatus($status);
})->with([
    'analyze permission' => [WebAnalyzePermission::VIEW->value, 200],
    'another permission' => [WebManagePermission::WORLDS_VIEW->value, 403],
]);

it('counts who took each step, and who also took every step before it', function () {
    $account = Account::factory()->create();
    $complete = ($this->playerJoining)('2026-07-01 00:00:00', '2026-07-12 10:00:00', $account);
    MinecraftHome::factory()->count(2)->create(['player_id' => $complete->id]);
    MinecraftVote::factory()->create(['player_id' => $complete->id]);
    Payment::factory()->create(['account_id' => $account->id]);

    $voterWithoutAccount = ($this->playerJoining)('2026-07-07 23:59:59', '2026-07-08 00:00:00');
    MinecraftVote::factory()->create(['player_id' => $voterWithoutAccount->id]);

    ($this->playerJoining)('2026-07-03 10:00:00', '2026-07-03 20:00:00');

    ($this->assertSteps)(reached: [3, 2, 1, 1, 1, 1], players: [3, 2, 1, 1, 2, 1]);
});

it('leaves out players who joined outside the range', function () {
    ($this->playerJoining)('2026-06-30 23:59:59', '2026-07-02 10:00:00');
    ($this->playerJoining)('2026-07-08 00:00:00');

    ($this->assertSteps)(reached: [0, 0, 0, 0, 0, 0], players: [0, 0, 0, 0, 0, 0]);
});

it('does not count a payment that was returned', function () {
    $account = Account::factory()->create();
    ($this->playerJoining)('2026-07-03 10:00:00', account: $account);
    Payment::factory()->create(['account_id' => $account->id, 'reversed_at' => now()]);

    ($this->assertSteps)(reached: [1, 0, 0, 0, 0, 0], players: [1, 0, 1, 0, 0, 0]);
});
