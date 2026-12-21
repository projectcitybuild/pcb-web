<?php

namespace App\Domains\PlayerMail\UseCases;

use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\PlayerMail\Data\MailCategory;
use App\Domains\PlayerMail\Exceptions\MailToSelfException;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\DB;

class SendPlayerMail
{
    /**
     * @throws MailToSelfException
     */
    public function execute(
        MinecraftPlayer $sender,
        MinecraftPlayer $recipient,
        string $subject,
        string $body,
    ): PlayerMailRecipient {
        if ($this->isMailToSelf($sender, $recipient)) {
            throw new MailToSelfException;
        }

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

    /**
     * Whether the recipient is the sender, or another player linked to the sender's account.
     */
    public function isMailToSelf(MinecraftPlayer $sender, MinecraftPlayer $recipient): bool
    {
        return $sender->is($recipient)
            || ($sender->account_id !== null && $sender->account_id === $recipient->account_id);
    }
}
