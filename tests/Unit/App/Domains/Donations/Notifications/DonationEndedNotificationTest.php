<?php

use App\Core\Data\JobQueue;
use App\Domains\Donations\Notifications\DonationEndedNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;

it('emails the donor a link to extend their donation', function () {
    $account = Account::factory()->create();
    $notification = new DonationEndedNotification;

    $mail = $notification->toMail($account);

    expect($notification->via($account))->toBe(['mail'])
        ->and($mail->subject)->toBe('Your Donation has Ended')
        ->and($mail->actionText)->toBe('Extend your donation')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_DONATE));
});

it('sends the email from the interactive queue', function () {
    expect((new DonationEndedNotification)->viaQueues())->toBe(['mail' => JobQueue::INTERACTIVE->value]);
});
