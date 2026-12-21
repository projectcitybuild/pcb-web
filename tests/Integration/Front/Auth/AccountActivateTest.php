<?php

use App\Domains\Activation\Notifications\AccountNeedsActivationNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\AccountActivation;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function activationLink(string $token): string
{
    return URL::signedRoute(RoutesWebFront::FRONT_ACTIVATE_VERIFY, ['token' => $token]);
}

describe('activation notice page', function () {
    it('shows the address the activation email was sent to', function () {
        $account = Account::factory()->unactivated()->create(['email' => 'pending@example.com']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACTIVATE))
            ->assertOk()
            ->assertSee('pending@example.com');
    });

    it('redirects an activated account to its profile', function () {
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACTIVATE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
    });

    it('redirects a guest to login', function () {
        $this->get(route(RoutesWebFront::FRONT_ACTIVATE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
    });
});

describe('activating with the emailed link', function () {
    it('activates the account, consumes the token and redirects to the profile', function () {
        $account = Account::factory()->unactivated()->create();
        $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)
            ->get(activationLink($activation->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE)
            ->assertSessionHas('success', 'Your account has been activated');

        expect($account->refresh()->activated)->toBeTrue();
        $this->assertModelMissing($activation);
    });

    it('redirects to the page the account originally requested', function () {
        $account = Account::factory()->unactivated()->create();
        $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)
            ->withSession(['url.intended' => '/my/path'])
            ->get(activationLink($activation->token))
            ->assertRedirect('/my/path');
    });

    it('rejects a link without a valid signature', function () {
        $account = Account::factory()->unactivated()->create();
        $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACTIVATE_VERIFY, ['token' => $activation->token]))
            ->assertForbidden();

        expect($account->refresh()->activated)->toBeFalse();
        $this->assertModelExists($activation);
    });

    it('rejects a signed link whose token matches no activation', function () {
        $account = Account::factory()->unactivated()->create();

        $this->actingAs($account)
            ->get(activationLink('unknown-token'))
            ->assertNotFound();

        expect($account->refresh()->activated)->toBeFalse();
    });

    it('rejects an expired activation token', function () {
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->unactivated()->create();
        $activation = AccountActivation::factory()->create([
            'account_id' => $account->id,
            'expires_at' => '2026-01-02 12:00:00',
        ]);
        $this->travelTo('2026-01-02 12:00:00');

        $this->actingAs($account)
            ->get(activationLink($activation->token))
            ->assertNotFound();

        expect($account->refresh()->activated)->toBeFalse();
    });

    it('forbids activating with a token issued to another account', function () {
        $account = Account::factory()->unactivated()->create();
        $otherAccount = Account::factory()->unactivated()->create();
        $otherActivation = AccountActivation::factory()->create(['account_id' => $otherAccount->id]);

        $this->actingAs($account)
            ->get(activationLink($otherActivation->token))
            ->assertForbidden();

        expect($account->refresh()->activated)->toBeFalse()
            ->and($otherAccount->refresh()->activated)->toBeFalse();
        $this->assertModelExists($otherActivation);
    });

    it('redirects a guest to login without consuming the token', function () {
        $account = Account::factory()->unactivated()->create();
        $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->get(activationLink($activation->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        expect($account->refresh()->activated)->toBeFalse();
        $this->assertModelExists($activation);
    });

    it('redirects an already activated account to its profile without consuming the token', function () {
        $account = Account::factory()->create();
        $activation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)
            ->get(activationLink($activation->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

        $this->assertModelExists($activation);
    });
});

describe('resending the activation email', function () {
    it('sends a new signed activation link to the account', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->unactivated()->create(['email' => 'pending@example.com']);

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACTIVATE)
            ->assertSessionHas('success', 'An activation email has been sent to pending@example.com.');

        $activation = AccountActivation::where('account_id', $account->id)->sole();
        expect($activation->expires_at->toDateTimeString())->toBe('2026-01-02 12:00:00');
        Notification::assertSentTo(
            $account,
            AccountNeedsActivationNotification::class,
            fn (AccountNeedsActivationNotification $notification) => $notification->toMail($account)->actionUrl === activationLink($activation->token),
        );
    });

    it('lets the resent link activate the account', function () {
        Notification::fake();
        $account = Account::factory()->unactivated()->create();
        $this->actingAs($account)->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND));
        $activationLink = null;
        Notification::assertSentTo($account, AccountNeedsActivationNotification::class, function ($notification) use ($account, &$activationLink) {
            $activationLink = $notification->toMail($account)->actionUrl;

            return true;
        });

        $this->actingAs($account)
            ->get($activationLink)
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

        expect($account->refresh()->activated)->toBeTrue();
    });

    it('stops an earlier activation link from working', function () {
        Notification::fake();
        $account = Account::factory()->unactivated()->create();
        $earlierActivation = AccountActivation::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND));

        $this->assertModelMissing($earlierActivation);
        $this->actingAs($account)
            ->get(activationLink($earlierActivation->token))
            ->assertNotFound();
        expect($account->refresh()->activated)->toBeFalse()
            ->and(AccountActivation::where('account_id', $account->id)->count())->toBe(1);
    });

    it('does not send an email to an activated account', function () {
        Notification::fake();
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

        $this->assertDatabaseCount(AccountActivation::tableName(), 0);
        Notification::assertNothingSent();
    });

    it('limits resends to three per minute', function () {
        Notification::fake();
        $account = Account::factory()->unactivated()->create();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->actingAs($account)->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND));
        }

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND))
            ->assertTooManyRequests();

        Notification::assertSentToTimes($account, AccountNeedsActivationNotification::class, 3);
    });

    it('redirects a guest to login', function () {
        Notification::fake();

        $this->post(route(RoutesWebFront::FRONT_ACTIVATE_RESEND))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        Notification::assertNothingSent();
    });
});

describe('unactivated accounts', function () {
    it('are sent to the activation notice from activated-only pages', function () {
        $account = Account::factory()->unactivated()->create();

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACTIVATE);
    });
});
