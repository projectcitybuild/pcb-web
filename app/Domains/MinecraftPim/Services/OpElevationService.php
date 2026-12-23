<?php

namespace App\Domains\MinecraftPim\Services;

use App\Core\Data\NotificationChannel;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPim\Exceptions\AlreadyElevatedException;
use App\Domains\MinecraftPim\Exceptions\NotElevatedException;
use App\Domains\MinecraftPim\Exceptions\UnknownPlayerException;
use App\Domains\MinecraftPim\Notifications\OpGrantedNotification;
use App\Domains\MinecraftPim\Notifications\OpRevokedNotification;
use App\Models\MinecraftPlayer;
use App\Models\PlayerOpElevation;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

class OpElevationService
{
    public function elevate(MinecraftUUID $playerUuid, string $reason): PlayerOpElevation
    {
        // Checked before anything is stored, so OP is never granted without staff being told about it.
        $channel = config('discord.webhook_op_elevation_channel');
        throw_if(blank($channel), RuntimeException::class, 'discord.webhook_op_elevation_channel is missing');

        // The player row is locked so two simultaneous grants cannot both find no active elevation.
        $elevation = DB::transaction(function () use ($playerUuid, $reason): PlayerOpElevation {
            $player = MinecraftPlayer::whereUuid($playerUuid)->lockForUpdate()->first();
            throw_if($player === null, UnknownPlayerException::class);

            $existing = PlayerOpElevation::where('player_id', $player->id)
                ->whereActive()
                ->first();

            if ($existing !== null) {
                $remaining = now()->diffForHumans($existing->ended_at, [
                    'syntax' => CarbonInterface::DIFF_ABSOLUTE,
                    'short' => true,
                    'parts' => 3,
                ]);
                throw new AlreadyElevatedException('You are already OP elevated ('.$remaining.' remaining)');
            }

            return PlayerOpElevation::create([
                'player_id' => $player->id,
                'reason' => $reason,
                'started_at' => now(),
                'ended_at' => now()->addHours(3),
            ]);
        });

        Notification::route(NotificationChannel::DISCORD->value, $channel)->notify(
            new OpGrantedNotification($elevation),
        );

        return $elevation;
    }

    public function end(MinecraftUUID $playerUuid): PlayerOpElevation
    {
        $player = MinecraftPlayer::whereUuid($playerUuid)->first();
        throw_if($player === null, UnknownPlayerException::class);

        $elevation = PlayerOpElevation::where('player_id', $player->id)
            ->whereActive()
            ->first();

        throw_if($elevation === null, NotElevatedException::class);

        $elevation->ended_at = now();
        $elevation->save();

        // Ending an elevation must never fail, so a missing channel is logged instead.
        $channel = config('discord.webhook_op_elevation_channel');
        if (blank($channel)) {
            Log::error('OP elevation ended without a Discord notification: discord.webhook_op_elevation_channel is missing.', [
                'elevation_id' => $elevation->id,
            ]);
        } else {
            Notification::route(NotificationChannel::DISCORD->value, $channel)->notify(
                new OpRevokedNotification($elevation),
            );
        }

        return $elevation;
    }
}
