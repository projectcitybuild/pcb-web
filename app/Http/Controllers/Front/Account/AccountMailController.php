<?php

namespace App\Http\Controllers\Front\Account;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Exceptions\MailToSelfException;
use App\Domains\MinecraftPlayerMail\UseCases\GetAccountMailInbox;
use App\Domains\MinecraftPlayerMail\UseCases\GetAccountSentMail;
use App\Domains\MinecraftPlayerMail\UseCases\MarkPlayerMailRead;
use App\Domains\MinecraftPlayerMail\UseCases\MarkPlayerMailUnread;
use App\Domains\MinecraftPlayerMail\UseCases\SendPlayerMail;
use App\Http\Controllers\WebController;
use App\Http\Requests\Front\Account\AccountReplyMailRequest;
use App\Http\Requests\Front\Account\AccountSendMailRequest;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use App\Models\PlayerMailRecipient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Lets players read and send the mail of their linked Minecraft players from the website.
 * The same mail is available in-game with the /mail command.
 */
final class AccountMailController extends WebController
{
    private const PER_PAGE = 20;
    private const RECIPIENT_NOT_FOUND = 'No player with this name has joined the server.';

    public function index(Request $request, GetAccountMailInbox $getInbox): View
    {
        $account = $this->account($request);

        return view('front.pages.account.mail.index', [
            'inbox' => $getInbox->execute($account, self::PER_PAGE),
            'hasLinkedPlayer' => $account->minecraftAccount()->exists(),
            'hasMultiplePlayers' => $account->minecraftAccount()->count() > 1,
        ]);
    }

    public function show(Request $request, int $recipient, MarkPlayerMailRead $markRead): View
    {
        $mailRecipient = $this->ownedRecipient($request, $recipient);
        $mailRecipient = $markRead->execute($mailRecipient->player, $mailRecipient->mail_id);
        $mailRecipient->load(['mail.sender', 'player']);

        return view('front.pages.account.mail.show', [
            'recipient' => $mailRecipient,
            'mail' => $mailRecipient->mail,
            'canReply' => $this->canReply($mailRecipient),
            'replySubject' => $this->replySubject($mailRecipient->mail->subject),
        ]);
    }

    public function sent(Request $request, GetAccountSentMail $getSentMail): View
    {
        $account = $this->account($request);

        return view('front.pages.account.mail.sent', [
            'sentMail' => $getSentMail->execute($account, self::PER_PAGE),
            'hasLinkedPlayer' => $account->minecraftAccount()->exists(),
            'hasMultiplePlayers' => $account->minecraftAccount()->count() > 1,
        ]);
    }

    public function showSent(Request $request, int $mail): View
    {
        $account = $this->account($request);

        $sentMail = PlayerMail::query()
            ->whereKey($mail)
            ->whereIn('sender_player_id', $account->minecraftAccount()->select('id'))
            ->with(['recipients' => fn ($query) => $query->withTrashed()->with('player:id,alias')])
            ->firstOrFail();

        return view('front.pages.account.mail.sent-show', [
            'mail' => $sentMail,
        ]);
    }

    public function create(Request $request): View
    {
        $account = $this->account($request);

        return view('front.pages.account.mail.create', [
            'senders' => $account->minecraftAccount()->orderBy('alias')->get(['id', 'alias']),
            'recipient' => $request->query('to'),
        ]);
    }

    /**
     * Checks a recipient name while the mail is written, so that a wrong name
     * shows before the whole message is typed.
     */
    public function findRecipient(Request $request): JsonResponse
    {
        $this->account($request);

        $input = $request->validate([
            'name' => ['required', 'string', 'max:16'],
        ]);

        $recipient = $this->findRecipientByName($input['name']);

        return response()->json([
            'found' => $recipient !== null,
            'alias' => $recipient?->alias,
            'message' => $recipient === null ? self::RECIPIENT_NOT_FOUND : null,
        ]);
    }

    public function store(AccountSendMailRequest $request, SendPlayerMail $sendPlayerMail): RedirectResponse
    {
        $account = $this->account($request);
        $input = $request->validated();

        $sender = isset($input['sender_player_id'])
            ? $account->minecraftAccount()->findOrFail($input['sender_player_id'])
            : $account->minecraftAccount()->first();

        if ($sender === null) {
            throw ValidationException::withMessages([
                'recipient' => 'Link your Minecraft account before you send mail.',
            ]);
        }

        $recipient = $this->findRecipientByName($input['recipient']);

        if ($recipient === null) {
            throw ValidationException::withMessages([
                'recipient' => self::RECIPIENT_NOT_FOUND,
            ]);
        }

        try {
            $sendPlayerMail->execute(
                sender: $sender,
                recipient: $recipient,
                subject: $input['subject'],
                body: $input['body'],
            );
        } catch (MailToSelfException $e) {
            throw ValidationException::withMessages(['recipient' => $e->getMessage()]);
        }

        return to_route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT)
            ->with('success', "Mail sent to {$recipient->alias}.");
    }

    public function reply(
        AccountReplyMailRequest $request,
        int $recipient,
        SendPlayerMail $sendPlayerMail,
    ): RedirectResponse {
        $mailRecipient = $this->ownedRecipient($request, $recipient);
        $mailRecipient->load(['mail.sender', 'player']);

        abort_unless($this->canReply($mailRecipient), 404);

        $input = $request->validated();

        $sendPlayerMail->execute(
            sender: $mailRecipient->player,
            recipient: $mailRecipient->mail->sender,
            subject: $input['subject'],
            body: $input['body'],
        );

        return to_route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $mailRecipient->id)
            ->with('success', 'Reply sent.');
    }

    public function markRead(Request $request, int $recipient, MarkPlayerMailRead $markRead): RedirectResponse
    {
        $mailRecipient = $this->ownedRecipient($request, $recipient);
        $markRead->execute($mailRecipient->player, $mailRecipient->mail_id);

        return redirect()->back()->with('success', 'Mail marked as read.');
    }

    /**
     * Returns to the inbox, because opening the mail again would mark it as read.
     */
    public function markUnread(Request $request, int $recipient, MarkPlayerMailUnread $markUnread): RedirectResponse
    {
        $mailRecipient = $this->ownedRecipient($request, $recipient);
        $markUnread->execute($mailRecipient->player, $mailRecipient->mail_id);

        return to_route(RoutesWebFront::FRONT_ACCOUNT_MAIL)
            ->with('success', 'Mail marked as unread.');
    }

    /**
     * Finds mail received by one of the account's players. Mail of other accounts is
     * not found, so that its existence is not shown.
     */
    private function ownedRecipient(Request $request, int $recipientId): PlayerMailRecipient
    {
        $account = $this->account($request);

        return PlayerMailRecipient::query()
            ->whereKey($recipientId)
            ->whereIn('player_id', $account->minecraftAccount()->select('id'))
            ->with('player')
            ->firstOrFail();
    }

    /**
     * Finds the player with this Minecraft name. When several players have used the
     * name, the one seen most recently gets the mail.
     */
    private function findRecipientByName(string $name): ?MinecraftPlayer
    {
        return MinecraftPlayer::query()
            ->where('alias', $name)
            ->orderByDesc('last_seen_at')
            ->first();
    }

    /**
     * Only direct mail from a player that still exists can get a reply.
     * Announcements and system mail have no player to reply to.
     */
    private function canReply(PlayerMailRecipient $recipient): bool
    {
        return $recipient->mail->category === MailCategory::DIRECT
            && $recipient->mail->sender !== null
            && ! app(SendPlayerMail::class)->isMailToSelf($recipient->player, $recipient->mail->sender);
    }

    private function replySubject(string $subject): string
    {
        $replySubject = str_starts_with(mb_strtolower($subject), 're:') ? $subject : "Re: {$subject}";

        return mb_substr($replySubject, 0, 191);
    }

    private function account(Request $request): Account
    {
        $account = $request->user();
        abort_unless($account instanceof Account, 401);

        return $account;
    }
}
