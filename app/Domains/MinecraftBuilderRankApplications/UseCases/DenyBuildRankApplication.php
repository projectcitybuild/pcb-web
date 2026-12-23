<?php

namespace App\Domains\MinecraftBuilderRankApplications\UseCases;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppDeclinedNotification;
use App\Models\BuilderRankApplication;
use Illuminate\Support\Facades\DB;

class DenyBuildRankApplication
{
    public function __construct(
        private AuditEventRecorder $auditEventRecorder,
    ) {}

    public function execute(
        int $applicationId,
        string $denyReason,
    ): BuilderRankApplication {
        // The application is locked while it is checked and decided, so two reviewers deciding at once cannot both
        // succeed.
        [$application, $oldStatus] = DB::transaction(function () use ($applicationId, $denyReason): array {
            $application = BuilderRankApplication::lockForUpdate()->findOrFail($applicationId);
            if ($application->isReviewed()) {
                throw new ConflictException('This application has already been decided.');
            }

            $oldStatus = $application->getOriginal('status');
            $application->status = ApplicationStatus::DENIED;
            $application->denied_reason = $denyReason;
            $application->closed_at = now();
            $application->save();

            return [$application, $oldStatus];
        });

        $application->account->notify(new BuilderRankAppDeclinedNotification($application));

        $this->auditEventRecorder->record(
            subject: $application,
            event: 'denied',
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => ApplicationStatus::DENIED->value],
        );

        return $application;
    }
}
