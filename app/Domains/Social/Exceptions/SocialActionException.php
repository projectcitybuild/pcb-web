<?php

namespace App\Domains\Social\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A block/friend action that can't be performed. The message is shown directly to the
 * player in-game, so keep it short and player-friendly.
 */
final class SocialActionException extends Exception implements ShouldntReport
{
    private function __construct(
        public readonly string $id,
        string $message,
        public readonly int $status,
    ) {
        parent::__construct($message);
    }

    public static function accountRequired(): self
    {
        return new self('account_required', 'You need to link a PCB account to use this. Type /register to get started.', Response::HTTP_FORBIDDEN);
    }

    public static function targetNotFound(): self
    {
        return new self('target_not_found', 'That player has never joined the server.', Response::HTTP_NOT_FOUND);
    }

    public static function targetAccountRequired(): self
    {
        return new self('target_account_required', "That player hasn't linked a PCB account.", Response::HTTP_NOT_FOUND);
    }

    public static function cannotTargetSelf(): self
    {
        return new self('cannot_target_self', "You can't do that to yourself.", Response::HTTP_CONFLICT);
    }

    public static function cannotBlockStaff(): self
    {
        return new self('cannot_block_staff', "Staff members can't be blocked.", Response::HTTP_FORBIDDEN);
    }

    public static function alreadyBlocked(): self
    {
        return new self('already_blocked', "You've already blocked that player.", Response::HTTP_CONFLICT);
    }

    public static function notBlocked(): self
    {
        return new self('not_blocked', "You haven't blocked that player.", Response::HTTP_NOT_FOUND);
    }

    public static function senderHasBlockedTarget(): self
    {
        return new self('sender_has_blocked_target', "You've blocked that player. Unblock them first.", Response::HTTP_CONFLICT);
    }

    /**
     * Deliberately vague so a player can't tell that they've been blocked.
     */
    public static function friendRequestUnavailable(): self
    {
        return new self('friend_request_unavailable', 'Unable to send a friend request to that player.', Response::HTTP_FORBIDDEN);
    }

    public static function alreadyFriends(): self
    {
        return new self('already_friends', "You're already friends with that player.", Response::HTTP_CONFLICT);
    }

    public static function requestAlreadySent(): self
    {
        return new self('friend_request_already_sent', "You've already sent that player a friend request.", Response::HTTP_CONFLICT);
    }

    public static function noPendingRequest(): self
    {
        return new self('friend_request_not_found', "You don't have a friend request from that player.", Response::HTTP_NOT_FOUND);
    }

    public static function notFriends(): self
    {
        return new self('not_friends', "You aren't friends with that player.", Response::HTTP_NOT_FOUND);
    }

    public function render(Request $request): Response
    {
        return response()->json(
            [
                'id' => $this->id,
                'message' => $this->getMessage(),
            ],
            $this->status,
        );
    }
}
