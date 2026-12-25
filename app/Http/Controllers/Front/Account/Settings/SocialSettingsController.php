<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Domains\Social\Exceptions\SocialActionException;
use App\Domains\Social\UseCases\AcceptFriendRequest;
use App\Domains\Social\UseCases\DeclineFriendRequest;
use App\Domains\Social\UseCases\RemoveFriend;
use App\Domains\Social\UseCases\UnblockAccount;
use App\Http\Controllers\WebController;
use App\Http\Data\Api\v3\Players\Social\SocialAccountData;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Shows the friends, friend requests and blocks that players manage in-game,
 * and lets them undo those relationships from the website.
 */
final class SocialSettingsController extends WebController
{
    public function show(Request $request): View
    {
        $account = $this->account($request);

        $friends = AccountFriendship::where('account_id', $account->id)
            ->with('friend.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountFriendship $friendship) => $this->entry($friendship->friend, $friendship->created_at));

        $incomingRequests = AccountFriendRequest::pending()
            ->where('recipient_account_id', $account->id)
            ->with('sender.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountFriendRequest $friendRequest) => $this->entry($friendRequest->sender, $friendRequest->created_at));

        $outgoingRequests = AccountFriendRequest::pending()
            ->where('sender_account_id', $account->id)
            ->with('recipient.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountFriendRequest $friendRequest) => $this->entry($friendRequest->recipient, $friendRequest->created_at));

        $blocks = AccountBlock::where('blocker_account_id', $account->id)
            ->with('blocked.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountBlock $block) => $this->entry($block->blocked, $block->created_at));

        return view('front.pages.account.settings.social', compact(
            'friends',
            'incomingRequests',
            'outgoingRequests',
            'blocks',
        ));
    }

    public function removeFriend(Request $request, Account $target, RemoveFriend $removeFriend): RedirectResponse
    {
        return $this->perform(
            fn (Account $account) => $removeFriend->execute($account, $target),
            'Friend removed.',
        );
    }

    public function acceptRequest(Request $request, Account $target, AcceptFriendRequest $acceptFriendRequest): RedirectResponse
    {
        return $this->perform(
            fn (Account $account) => $acceptFriendRequest->execute(recipient: $account, sender: $target),
            'Friend request accepted.',
        );
    }

    public function declineRequest(Request $request, Account $target, DeclineFriendRequest $declineFriendRequest): RedirectResponse
    {
        return $this->perform(
            fn (Account $account) => $declineFriendRequest->execute(recipient: $account, sender: $target),
            'Friend request declined.',
        );
    }

    public function cancelRequest(Request $request, Account $target, DeclineFriendRequest $declineFriendRequest): RedirectResponse
    {
        return $this->perform(
            fn (Account $account) => $declineFriendRequest->execute(recipient: $target, sender: $account),
            'Friend request cancelled.',
        );
    }

    public function unblock(Request $request, Account $target, UnblockAccount $unblockAccount): RedirectResponse
    {
        return $this->perform(
            fn (Account $account) => $unblockAccount->execute($account, $target),
            'Player unblocked.',
        );
    }

    /**
     * @param  Closure(Account): void  $action
     */
    private function perform(Closure $action, string $successMessage): RedirectResponse
    {
        try {
            $action($this->account(request()));
        } catch (SocialActionException $exception) {
            return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL)
                ->with('error', $exception->getMessage());
        }

        return to_route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL)
            ->with('success', $successMessage);
    }

    /**
     * @return array{id: int, data: SocialAccountData}
     */
    private function entry(Account $other, CarbonInterface $since): array
    {
        return [
            'id' => $other->id,
            'data' => SocialAccountData::fromAccount($other, $since),
        ];
    }

    private function account(Request $request): Account
    {
        $account = $request->user();
        abort_unless($account instanceof Account, 401);

        return $account;
    }
}
