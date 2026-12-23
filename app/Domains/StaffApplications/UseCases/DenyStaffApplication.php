<?php

namespace App\Domains\StaffApplications\UseCases;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppDeclinedNotification;
use App\Models\StaffApplication;
use Illuminate\Support\Facades\DB;

final class DenyStaffApplication
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    public function execute(StaffApplication $application, string $denyReason): StaffApplication
    {
        // The application is locked while it is checked and decided, so two reviewers deciding at once cannot both
        // succeed.
        $application = DB::transaction(function () use ($application, $denyReason): StaffApplication {
            $application = StaffApplication::lockForUpdate()->findOrFail($application->getKey());
            if ($application->isReviewed()) {
                throw new ConflictException('This application has already been decided.');
            }

            $application->update([
                'status' => StaffApplicationStatus::DENIED,
                'denied_reason' => $denyReason,
                'closed_at' => now(),
            ]);

            return $application;
        });

        $application->account->notify(new StaffAppDeclinedNotification($application));

        $this->auditEventRecorder->record(
            subject: $application,
            event: 'denied',
            oldValues: ['status' => StaffApplicationStatus::PENDING->value],
            newValues: ['status' => StaffApplicationStatus::DENIED->value],
        );

        return $application;
    }
}
