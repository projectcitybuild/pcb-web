<?php

use App\Domains\MinecraftPlayerReports\Data\PlayerReportStatus;
use App\Domains\MinecraftPlayerReports\Exceptions\PlayerReportAlreadyCompletedException;
use App\Domains\MinecraftPlayerReports\UseCases\CompletePlayerReport;
use App\Models\Account;
use App\Models\PlayerReport;
use Illuminate\Support\Facades\Notification;

it('refuses to complete a report that another reviewer completed after it was loaded', function () {
    Notification::fake();
    $report = PlayerReport::factory()->create(['reporter_email' => 'reporter@example.com']);
    PlayerReport::whereKey($report->id)->update([
        'status' => PlayerReportStatus::COMPLETED->value,
        'completion_message' => 'Original',
    ]);

    expect(fn () => app(CompletePlayerReport::class)->execute($report, Account::factory()->create(), 'Overwrite'))
        ->toThrow(PlayerReportAlreadyCompletedException::class);

    expect($report->refresh()->completion_message)->toBe('Original');
    Notification::assertNothingSent();
});
