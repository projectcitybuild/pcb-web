<?php

namespace App\Console\Commands;

use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Links mail that has no sender player to a player, by the sender name of the mail. For example, mail imported from
 * EssentialsX legacy mail, which only has the sender's name.
 */
#[Signature('mail:set-sender
    {sender_name : The sender name of the mail. Case is ignored}
    {player_id : The ID of the player that sent the mail}
    {--force : Do not ask before the mail is changed}')]
final class SetMailSenderPlayer extends Command
{
    public function handle(): int
    {
        $senderName = (string) $this->argument('sender_name');
        $player = MinecraftPlayer::find($this->argument('player_id'));

        if ($player === null) {
            $this->error("No player has the ID {$this->argument('player_id')}.");

            return self::FAILURE;
        }

        $mail = PlayerMail::query()
            ->whereNull('sender_player_id')
            ->where('sender_name', $senderName);
        $mailCount = $mail->count();

        if ($mailCount === 0) {
            $this->info("No mail without a sender player has the sender name \"{$senderName}\".");

            return self::SUCCESS;
        }

        $this->line("{$mailCount} mail from \"{$senderName}\" will be linked to player {$player->id} ({$player->alias}, {$player->uuid}).");
        if (! $this->option('force') && ! $this->confirm('Continue?')) {
            $this->warn('No mail was changed.');

            return self::FAILURE;
        }

        $updated = $mail->update(['sender_player_id' => $player->id]);
        $this->info("Linked {$updated} mail to player {$player->id}.");

        return self::SUCCESS;
    }
}
