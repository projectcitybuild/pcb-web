<?php

namespace App\Domains\BuilderRankApplications\UseCases;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\BuilderRankApplications\Data\ApplicationStatus;
use App\Domains\BuilderRankApplications\Notifications\BuilderRankAppApprovedNotification;
use App\Domains\Entitlements\UseCases\ChangeAccountRoles;
use App\Models\BuilderRankApplication;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class ApproveBuildRankApplication
{
    public function __construct(
        private AuditEventRecorder $auditEventRecorder,
        private ChangeAccountRoles $changeAccountRoles,
    ) {}

    public function execute(
        int $applicationId,
        int $promoteRoleId,
    ): BuilderRankApplication {
        $promoteRole = Role::findOrFail($promoteRoleId);

        // The application is locked while it is checked and decided, so two reviewers deciding at once cannot both
        // succeed.
        [$application, $oldStatus] = DB::transaction(function () use ($applicationId, $promoteRole): array {
            $application = BuilderRankApplication::lockForUpdate()->findOrFail($applicationId);
            if ($application->isReviewed()) {
                throw new ConflictException('This application has already been decided.');
            }

            $oldStatus = $application->getRawOriginal('status');
            $application->status = ApplicationStatus::APPROVED;
            $application->closed_at = now();
            $application->save();

            $updatedRoleIds = $application
                ->account
                ->roles()
                ->where('role_type', '!=', 'build')
                ->pluck('roles.id')
                ->push($promoteRole->id);

            $this->changeAccountRoles->replace($application->account, $updatedRoleIds->all());

            return [$application, $oldStatus];
        });

        $application->account->notify(
            new BuilderRankAppApprovedNotification(
                builderRankApplication: $application,
                rolePromotedTo: $promoteRole,
            )
        );

        $this->auditEventRecorder->record(
            subject: $application,
            event: 'approved',
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => ApplicationStatus::APPROVED->value],
        );

        return $application;
    }
}
