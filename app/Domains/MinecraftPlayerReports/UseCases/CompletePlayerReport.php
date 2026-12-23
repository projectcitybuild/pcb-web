<?php

namespace App\Domains\MinecraftPlayerReports\UseCases;

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportStatus;
use App\Domains\MinecraftPlayerReports\Exceptions\PlayerReportAlreadyCompletedException;
use App\Models\Account;
use App\Models\PlayerReport;
use App\Notifications\PlayerReportCompletedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

final class CompletePlayerReport
{
    /**
     * @throws PlayerReportAlreadyCompletedException if the report has already been completed
     */
    public function execute(PlayerReport $playerReport, Account $resolvedBy, ?string $completionMessage): void
    {
        // The report is locked while it is checked and completed, so two reviewers completing it at once cannot both
        // succeed.
        $completedReport = DB::transaction(function () use ($playerReport, $resolvedBy, $completionMessage): PlayerReport {
            $lockedReport = PlayerReport::lockForUpdate()->findOrFail($playerReport->id);
            throw_if($lockedReport->status !== PlayerReportStatus::OPEN, new PlayerReportAlreadyCompletedException);

            $lockedReport->forceFill([
                'status' => PlayerReportStatus::COMPLETED,
                'completion_message' => $completionMessage,
                'resolved_by_account_id' => $resolvedBy->getAuthIdentifier(),
                'resolved_at' => now(),
            ])->save();

            return $lockedReport;
        });

        if ($completedReport->reporter_email !== null && filled($completedReport->completion_message)) {
            $notification = new PlayerReportCompletedNotification(
                reportId: $completedReport->id,
                reportSubject: $completedReport->subject,
                message: $completedReport->completion_message,
            );
            Notification::route(NotificationChannel::MAIL->value, $completedReport->reporter_email)
                ->notify($notification);
        }
    }
}
