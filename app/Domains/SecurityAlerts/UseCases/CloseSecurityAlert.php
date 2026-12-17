<?php

namespace App\Domains\SecurityAlerts\UseCases;

use App\Domains\SecurityAlerts\Data\SecurityAlertResolutionReason;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertResolvedNotification;
use App\Domains\SecurityAlerts\Services\SecurityAlertActivityRecorder;
use App\Models\Account;
use App\Models\SecurityAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class CloseSecurityAlert
{
    public function __construct(
        private SecurityAlertActivityRecorder $activityRecorder,
    ) {}

    /**
     * Closes a security alert and records the activity.
     * If no user is assigned, the closing user is assigned to the alert.
     *
     * @throws ValidationException if the alert is already closed
     */
    public function execute(SecurityAlert $securityAlert, Account $account, SecurityAlertResolutionReason $reason): void
    {
        $this->activityRecorder->record($securityAlert, $account, 'closed', function (SecurityAlert $alert) use ($account, $reason): ?array {
            if ($alert->status === SecurityAlertStatus::CLOSED) {
                throw ValidationException::withMessages([
                    'status' => 'This alert is already closed.',
                ]);
            }

            $alert->forceFill([
                'status' => SecurityAlertStatus::CLOSED,
                'active_deduplication_key' => null,
                'closed_at' => now(),
                'closed_by' => $account->id,
                'resolution_reason' => $reason,
            ]);

            $metadata = ['resolution_reason' => $reason->value];

            if ($alert->assigned_to === null) {
                $alert->assigned_to = $account->id;
                $metadata['assigned_to'] = $account->id;
            }

            return $metadata;
        });

        $webhook = $securityAlert->routeNotificationForDiscord();

        if (! is_string($webhook) || trim($webhook) === '') {
            Log::warning('A resolved security alert was persisted without a Discord notification channel.', [
                'alert_id' => $securityAlert->id,
            ]);

            return;
        }

        $securityAlert->notify((new SecurityAlertResolvedNotification($securityAlert->id))->afterCommit());
    }
}
