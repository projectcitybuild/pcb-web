<?php

namespace App\Domains\StaffApplications\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppApprovedNotification;
use App\Models\StaffApplication;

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
        abort_if($application->isReviewed(), 409);

        $application->update([
            'status' => StaffApplicationStatus::APPROVED,
            'closed_at' => now(),
        ]);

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
