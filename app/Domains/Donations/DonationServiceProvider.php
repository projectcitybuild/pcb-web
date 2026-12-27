<?php

namespace App\Domains\Donations;

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\Donations\Components\DonationBarComponent;
use App\Domains\Donations\Components\DonationCardComponent;
use App\Domains\Donations\Listeners\DonationListener;
use App\Domains\Donations\Listeners\TakeBackReversedDonation;
use App\Models\DonationPerk;
use App\Models\Payment;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class DonationServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::component('donation-bar', DonationBarComponent::class);
        Blade::component('donation-card', DonationCardComponent::class);

        Event::listen(
            PaymentCreated::class,
            DonationListener::class,
        );
        Event::listen(
            PaymentReversed::class,
            TakeBackReversedDonation::class,
        );

        DonationPerk::observe(DonationPerkObserver::class);
        Payment::observe(DonationPaymentObserver::class);

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('donor-perks:expire', 'Expire donor perks')
                ->everyFiveMinutes();
        });
    }
}
