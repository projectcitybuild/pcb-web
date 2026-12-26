<?php

namespace App\Domains\MinecraftPlayerMail\UseCases;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Events\PlayerMailReceived;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\DB;

/**
 * Sends automated mail to one player, for example when the system awards something to them.
 * It has no sending player, so the recipient can't reply to it.
 */
class SendSystemMail
{
    private const SENDER_NAME = 'Project City Build';

    /**
     * The subject and body are shown as MiniMessage.
     */
    public function execute(MinecraftPlayer $recipient, string $subject, string $body): PlayerMailRecipient
    {
        return DB::transaction(function () use ($recipient, $subject, $body): PlayerMailRecipient {
            $mail = PlayerMail::create([
                'sender_name' => self::SENDER_NAME,
                'category' => MailCategory::SYSTEM,
                'subject' => $subject,
                'body' => $body,
            ]);

            $mailRecipient = $recipient->mailRecipients()->create([
                'mail_id' => $mail->id,
                'received_at' => $mail->created_at,
            ]);

            PlayerMailReceived::dispatch([$recipient->id], MailCategory::SYSTEM, $mail->sender_name);

            return $mailRecipient;
        });
    }
}
