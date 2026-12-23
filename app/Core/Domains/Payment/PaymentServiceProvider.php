<?php

namespace App\Core\Domains\Payment;

use App\Console\Commands\DispatchPaymentFulfilments;
use App\Core\Domains\Payment\Listeners\StripeEventListener;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\StripeClient;

final class PaymentServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(StripeClient::class, function ($app) {
            return new StripeClient(config('services.stripe.secret'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(
            WebhookReceived::class,
            StripeEventListener::class,
        );

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(DispatchPaymentFulfilments::class, 'Dispatch pending payment fulfilments')
                ->everyMinute()
                ->withoutOverlapping();
        });
    }
}
