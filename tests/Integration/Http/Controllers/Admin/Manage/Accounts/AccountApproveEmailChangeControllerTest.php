<?php

use App\Domains\EmailChange\Notifications\EmailChangedNotification;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\EmailChange;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('force approves a pending email change and notifies the old address', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['email' => 'old@example.test']);
    $emailChange = EmailChange::factory()->create([
        'account_id' => $account->id,
        'email' => 'new@example.test',
    ]);

    $this->actingAs($manager)
        ->from(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE, [$account, $emailChange]))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account))
        ->assertSessionHas('success', 'Email change force approved');

    expect($account->fresh()->email)->toBe('new@example.test');
    $this->assertModelMissing($emailChange);
    Notification::assertSentOnDemand(
        EmailChangedNotification::class,
        fn (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'old@example.test',
    );
});

it('rejects approving an email change that belongs to a different account', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $account = Account::factory()->create(['email' => 'target@example.test']);
    $otherAccount = Account::factory()->create(['email' => 'other@example.test']);
    $otherEmailChange = EmailChange::factory()->create([
        'account_id' => $otherAccount->id,
        'email' => 'hijack@example.test',
    ]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE, [$account, $otherEmailChange]))
        ->assertUnprocessable();

    expect($account->fresh()->email)->toBe('target@example.test')
        ->and($otherAccount->fresh()->email)->toBe('other@example.test');
    $this->assertModelExists($otherEmailChange);
    Notification::assertNothingSent();
});

it('forbids approving an email change without the account edit permission', function () {
    Notification::fake();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_VIEW->value]);
    $account = Account::factory()->create(['email' => 'old@example.test']);
    $emailChange = EmailChange::factory()->create(['account_id' => $account->id]);

    $this->actingAs($viewer)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE, [$account, $emailChange]))
        ->assertForbidden();

    expect($account->fresh()->email)->toBe('old@example.test');
    $this->assertModelExists($emailChange);
    Notification::assertNothingSent();
});

it('forbids a non-admin from approving an email change of a staff member', function () {
    Notification::fake();
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ACCOUNTS_EDIT->value]);
    $staff = $this->staffAccount();
    $originalEmail = $staff->email;
    $emailChange = EmailChange::factory()->create(['account_id' => $staff->id]);

    $this->actingAs($manager)
        ->post(route(RoutesWebAdmin::MANAGE_ACCOUNTS_EMAIL_CHANGE_APPROVE, [$staff, $emailChange]))
        ->assertForbidden();

    expect($staff->fresh()->email)->toBe($originalEmail);
    Notification::assertNothingSent();
});
