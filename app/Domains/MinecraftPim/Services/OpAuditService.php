<?php

namespace App\Domains\MinecraftPim\Services;

use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftPim\Notifications\OpCommandUsedNotification;
use App\Models\CommandAudit;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class OpAuditService
{
    public function logOpCommand(
        string $command,
        string $actor,
        string $ip,
        ?string $meta
    ) {
        if (! Str::startsWith($command, '/')) {
            $command = '/'.$command;
        }

        $audit = CommandAudit::create([
            'command' => $command,
            'actor' => $actor,
            'ip' => $ip,
            'meta' => $meta,
            'created_at' => now(),
        ]);

        // The command has already run, so the audit is kept and a missing channel is logged instead of failing.
        $channel = config('discord.webhook_op_elevation_channel');
        if (blank($channel)) {
            Log::error('OP command audited without a Discord notification: discord.webhook_op_elevation_channel is missing.', [
                'command_audit_id' => $audit->id,
            ]);
        } else {
            Notification::route(NotificationChannel::DISCORD->value, $channel)->notify(
                new OpCommandUsedNotification($audit),
            );
        }

        return response(null, status: Response::HTTP_CREATED);
    }
}
