<?php

use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\UseCases\ApproveStaffApplication;
use App\Domains\StaffApplications\UseCases\DenyStaffApplication;
use App\Models\StaffApplication;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    Notification::fake();
});

/**
 * Decides the application with the named use case.
 */
function decideStaffApplication(string $decision, StaffApplication $application): StaffApplication
{
    return $decision === 'approve'
        ? app(ApproveStaffApplication::class)->execute($application)
        : app(DenyStaffApplication::class)->execute($application, 'Not this time');
}

it('refuses a decision when another reviewer decided after the application was loaded', function (string $decision) {
    $application = StaffApplication::factory()->create();
    $staleCopy = StaffApplication::findOrFail($application->id);
    StaffApplication::whereKey($application->id)->update(['status' => StaffApplicationStatus::DENIED, 'closed_at' => now()]);

    expect(fn () => decideStaffApplication($decision, $staleCopy))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(409));

    expect($application->fresh()->status)->toBe(StaffApplicationStatus::DENIED);
    Notification::assertNothingSent();
})->with(['approve', 'deny']);

it('locks the application row while deciding', function (string $decision) {
    $application = StaffApplication::factory()->create();
    $lockingQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$lockingQueries) {
        if (str_contains($query->sql, '`staff_applications`') && str_ends_with($query->sql, 'for update')) {
            $lockingQueries++;
        }
    });

    decideStaffApplication($decision, $application);

    expect($lockingQueries)->toBe(1);
})->with(['approve', 'deny']);
