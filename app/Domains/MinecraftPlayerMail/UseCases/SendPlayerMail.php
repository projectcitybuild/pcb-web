<?php

namespace App\Domains\MinecraftPlayerMail\UseCases;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftItemContentModeration\Data\ItemContentType;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentAuditRecorder;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Events\PlayerMailReceived;
use App\Domains\MinecraftPlayerMail\Exceptions\MailToSelfException;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendPlayerMail
{
    public function __construct(
        private readonly ItemContentAuditRecorder $contentAuditRecorder,
    ) {}

    /**
     * Sends the mail and queues its subject and body for content moderation in the same transaction.
     *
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

            $this->contentAuditRecorder->record(
                serverId: null,
                eventId: (string) Str::uuid(),
                occurredAt: $mail->created_at->toImmutable(),
                playerUuid: $this->fullUuid($sender),
                playerName: $sender->alias,
                contentType: ItemContentType::MAIL,
                content: $body,
                textFields: [
                    'mail.subject' => $subject,
                    'mail.body' => $body,
                ],
                metadata: [
                    'mail_id' => $mail->id,
                    'recipient_uuid' => $this->fullUuid($recipient),
                    'recipient_name' => $recipient->alias,
                ],
            );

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

    /**
     * The player's UUID with dashes, as servers report it in item content audits.
     */
    private function fullUuid(MinecraftPlayer $player): string
    {
        return MinecraftUUID::tryParse($player->uuid)?->full() ?? $player->uuid;
    }
}
