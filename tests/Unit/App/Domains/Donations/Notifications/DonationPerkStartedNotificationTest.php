<?php

use App\Core\Data\JobQueue;
use App\Domains\Donations\Notifications\DonationPerkStartedNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Carbon;

it('emails the donor when their perks expire, with a link to their donations', function () {
    $account = Account::factory()->create();
    $notification = new DonationPerkStartedNotification(Carbon::parse('2026-07-04 15:30:00'));

    $mail = $notification->toMail($account);

    expect($notification->via($account))->toBe(['mail'])
        ->and($mail->subject)->toBe('Thank you for donating!')
        ->and($mail->introLines)->toContain('Your period of donor perks has now begun and will expire on Jul 4, 2026')
        ->and($mail->actionText)->toBe('View Your Donations')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS));
});

it('sends the email from the interactive queue', function () {
    $notification = new DonationPerkStartedNotification(Carbon::parse('2026-07-04 15:30:00'));

    expect($notification->viaQueues())->toBe(['mail' => JobQueue::INTERACTIVE->value]);
});
