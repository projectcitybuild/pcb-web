<?php

use App\Core\Domains\Auditing\Causers\SystemCauser;
use App\Core\Domains\Auditing\Causers\SystemCauseResolver;

it('names the system causer only while its callback runs', function () {
    config(['audit.console' => false]);

    $seen = SystemCauseResolver::runAs(SystemCauser::STRIPE_WEBHOOK, fn () => [
        'causer' => SystemCauseResolver::getCauserName(),
        'console' => config('audit.console'),
    ]);

    expect($seen)->toBe(['causer' => 'Stripe', 'console' => true]);
    expect(SystemCauseResolver::getCauserName())->toBeNull();
    expect(config('audit.console'))->toBeFalse();
});

it('restores the outer causer after a nested run', function () {
    $names = SystemCauseResolver::runAs(SystemCauser::DONOR_REWARDS, function (): array {
        $inner = SystemCauseResolver::runAs(SystemCauser::UNACTIVATED_CLEANUP, fn () => SystemCauseResolver::getCauserName());

        return [$inner, SystemCauseResolver::getCauserName()];
    });

    expect($names)->toBe(['Unactivated Cleanup', 'Donor Rewards']);
});

it('restores the causer and console setting when the callback throws', function () {
    config(['audit.console' => false]);

    expect(fn () => SystemCauseResolver::runAs(SystemCauser::PERK_EXPIRY, function (): void {
        throw new RuntimeException('failed');
    }))->toThrow(RuntimeException::class, 'failed');

    expect(SystemCauseResolver::getCauserName())->toBeNull();
    expect(config('audit.console'))->toBeFalse();
});
