<?php

namespace App\Domains\StaffApplications\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppDeclinedNotification;
use App\Models\StaffApplication;

final class DenyStaffApplication
{
    public function __construct(
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    public function execute(StaffApplication $application, string $denyReason): StaffApplication
    {
        abort_if($application->isReviewed(), 409);

        $application->update([
            'status' => StaffApplicationStatus::DENIED,
            'denied_reason' => $denyReason,
            'closed_at' => now(),
        ]);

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
