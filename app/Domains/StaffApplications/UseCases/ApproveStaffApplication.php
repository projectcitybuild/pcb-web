<?php

namespace App\Domains\StaffApplications\UseCases;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppApprovedNotification;
use App\Models\StaffApplication;
use Illuminate\Support\Facades\DB;

/**
 * Closes the application as successful. Staff roles are assigned separately once onboarding is complete.
 */
final class ApproveStaffApplication
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    public function execute(StaffApplication $application): StaffApplication
    {
        // The application is locked while it is checked and decided, so two reviewers deciding at once cannot both
        // succeed.
        $application = DB::transaction(function () use ($application): StaffApplication {
            $application = StaffApplication::lockForUpdate()->findOrFail($application->getKey());
            if ($application->isReviewed()) {
                throw new ConflictException('This application has already been decided.');
            }

            $application->update([
                'status' => StaffApplicationStatus::APPROVED,
                'closed_at' => now(),
            ]);

            return $application;
        });

        $application->account->notify(new StaffAppApprovedNotification($application));

        $this->auditEventRecorder->record(
            subject: $application,
            event: 'approved',
            oldValues: ['status' => StaffApplicationStatus::PENDING->value],
            newValues: ['status' => StaffApplicationStatus::APPROVED->value],
        );

        return $application;
    }
}
