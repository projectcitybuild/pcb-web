<?php

use App\Domains\MinecraftBanAppeals\BanAppealSignedUrl;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use Illuminate\Support\Facades\URL;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('forbids guests without a signed link to an account-owned appeal', function () {
    $banAppeal = BanAppeal::factory()->for(Account::factory())->create();

    $this->get(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal))
        ->assertForbidden();
});

it('forbids a signed link that was altered to point at another appeal', function () {
    $banAppeal = BanAppeal::factory()->for(Account::factory())->create();
    $otherAppeal = BanAppeal::factory()->for(Account::factory())->create();
    $signedUrl = URL::signedRoute(RoutesWebFront::FRONT_APPEAL_SHOW, ['banAppeal' => $banAppeal]);

    $this->get(str_replace("/appeal/{$banAppeal->id}?", "/appeal/{$otherAppeal->id}?", $signedUrl))
        ->assertForbidden();
});

it('forbids guests without a signed link to a guest appeal', function () {
    $banAppeal = BanAppeal::factory()->create(['account_id' => null]);

    $this->get(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal))
        ->assertForbidden();
});

it('forbids a signed-in account that does not own the appeal', function () {
    $banAppeal = BanAppeal::factory()->for(Account::factory())->create();

    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal))
        ->assertForbidden();
});

it('shows the appeal through a signed link', function () {
    $banAppeal = BanAppeal::factory()->create(['unban_reason' => 'I was wrongly banned']);

    $this->get(URL::signedRoute(RoutesWebFront::FRONT_APPEAL_SHOW, ['banAppeal' => $banAppeal]))
        ->assertOk()
        ->assertSeeText('In review')
        ->assertSeeText('I was wrongly banned');
});

it('emails a link that opens the appeal without signing in', function () {
    $banAppeal = BanAppeal::factory()->for(Account::factory())->create(['unban_reason' => 'I was wrongly banned']);

    $this->get(BanAppealSignedUrl::for($banAppeal))
        ->assertOk()
        ->assertSeeText('I was wrongly banned');
});

it('shows the appeal to the account that submitted it', function () {
    $account = Account::factory()->create();
    $banAppeal = BanAppeal::factory()->for($account)->create(['unban_reason' => 'My own appeal']);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal))
        ->assertOk()
        ->assertSeeText('My own appeal');
});

it('shows the appeal to staff who may view ban appeals', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BAN_APPEALS_VIEW->value]);
    $banAppeal = BanAppeal::factory()->create(['unban_reason' => 'Reviewer can see this']);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal))
        ->assertOk()
        ->assertSeeText('Reviewer can see this');
});

it('shows the staff decision once the appeal is decided', function (string $state, string $heading) {
    $banAppeal = BanAppeal::factory()->{$state}()->create([
        'decision_note' => 'Staff decision text',
        'decided_at' => '2025-04-05 14:30:00',
    ]);

    $this->get(URL::signedRoute(RoutesWebFront::FRONT_APPEAL_SHOW, ['banAppeal' => $banAppeal]))
        ->assertOk()
        ->assertSeeText($heading)
        ->assertSeeText('Staff decision text')
        ->assertSeeText('Apr 5th, 2025 - 02:30PM')
        ->assertDontSeeText('In review');
})->with([
    'unbanned' => ['unbanned', 'Unbanned'],
    'reduced, with the ban since deleted' => ['tempBanned', 'Ban reduced'],
    'denied' => ['denied', 'Appeal denied'],
]);

it('escapes appellant and staff text', function () {
    $banAppeal = BanAppeal::factory()->denied()->create([
        'unban_reason' => '<script>alert("reason")</script>',
        'ban_reason' => '<img src=x onerror=alert(1)>',
        'decision_note' => '<script>alert("note")</script>',
    ]);

    $this->get(URL::signedRoute(RoutesWebFront::FRONT_APPEAL_SHOW, ['banAppeal' => $banAppeal]))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert', false)
        ->assertDontSee('<script>alert("reason")</script>', false)
        ->assertDontSee('<script>alert("note")</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false);
});
