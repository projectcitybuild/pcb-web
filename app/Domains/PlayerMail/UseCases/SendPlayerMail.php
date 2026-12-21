<?php

namespace App\Domains\PlayerMail\UseCases;

use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\PlayerMail\Data\MailCategory;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\DB;

class SendPlayerMail
{
    public function execute(
        MinecraftPlayer $sender,
        MinecraftPlayer $recipient,
        string $subject,
        string $body,
    ): PlayerMailRecipient {
        return DB::transaction(function () use ($sender, $recipient, $subject, $body): PlayerMailRecipient {
            $mail = $sender->sentMail()->create([
                'sender_name' => $sender->alias ?? $sender->uuid,
                'category' => MailCategory::DIRECT,
                'subject' => $subject,
                'body' => $body,
            ]);

            $mailRecipient = $recipient->mailRecipients()->create([
                'mail_id' => $mail->id,
                'received_at' => $mail->created_at,
            ]);

            PlayerMailReceived::dispatch([$recipient->id], MailCategory::DIRECT, $mail->sender_name);

            return $mailRecipient;
        });
    }
}
