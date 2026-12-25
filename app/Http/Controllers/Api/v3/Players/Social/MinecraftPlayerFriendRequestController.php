<?php

namespace App\Http\Controllers\Api\v3\Players\Social;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Social\Services\SocialAccountResolver;
use App\Domains\Social\UseCases\AcceptFriendRequest;
use App\Domains\Social\UseCases\DeclineFriendRequest;
use App\Domains\Social\UseCases\SendFriendRequest;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Players\Social\FriendRequestResultData;
use App\Http\Data\Api\v3\Players\Social\FriendRequestsData;
use App\Http\Data\Api\v3\Players\Social\SocialAccountData;
use App\Models\AccountFriendRequest;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MinecraftPlayerFriendRequestController extends ApiController
{
    public function __construct(
        private readonly SocialAccountResolver $resolver,
    ) {}

    /**
     * Pending (unexpired) friend requests sent to and by this player.
     */
    public function index(MinecraftUUID $minecraftUUID): FriendRequestsData
    {
        $account = $this->resolver->actor($minecraftUUID);

        $incoming = AccountFriendRequest::pending()
            ->where('recipient_account_id', $account->id)
            ->with('sender.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountFriendRequest $request) => SocialAccountData::fromAccount($request->sender, $request->created_at))
            ->all();

        $outgoing = AccountFriendRequest::pending()
            ->where('sender_account_id', $account->id)
            ->with('recipient.minecraftAccount')
            ->latest()
            ->get()
            ->map(fn (AccountFriendRequest $request) => SocialAccountData::fromAccount($request->recipient, $request->created_at))
            ->all();

        return new FriendRequestsData(incoming: $incoming, outgoing: $outgoing);
    }

    /**
     * Send a friend request. If the target already sent this player a request, they
     * become friends immediately and the outcome is `accepted`.
     */
    #[OpenApiResponse(status: 201, type: FriendRequestResultData::class)]
    public function store(
        Request $request,
        MinecraftUUID $minecraftUUID,
        SendFriendRequest $sendFriendRequest,
    ): JsonResponse {
        $validated = $request->validate([
            'target_uuid' => ['required', 'string', new MinecraftUUIDRule],
        ]);
        [$sender, $recipient] = $this->resolver->actorAndTarget(
            $minecraftUUID,
            new MinecraftUUID($validated['target_uuid']),
        );

        $outcome = $sendFriendRequest->execute($sender, $recipient);

        return response()->json((new FriendRequestResultData($outcome))->toArray(), 201);
    }

    /**
     * Accept a friend request that the target player sent to this player.
     */
    public function accept(
        MinecraftUUID $minecraftUUID,
        string $targetUuid,
        AcceptFriendRequest $acceptFriendRequest,
    ): JsonResponse {
        [$recipient, $sender] = $this->resolver->actorAndTarget($minecraftUUID, new MinecraftUUID($targetUuid));

        $acceptFriendRequest->execute(recipient: $recipient, sender: $sender);

        return response()->json([]);
    }

    /**
     * Decline a friend request that the target player sent to this player.
     */
    public function destroy(
        MinecraftUUID $minecraftUUID,
        string $targetUuid,
        DeclineFriendRequest $declineFriendRequest,
    ): JsonResponse {
        [$recipient, $sender] = $this->resolver->actorAndTarget($minecraftUUID, new MinecraftUUID($targetUuid));

        $declineFriendRequest->execute(recipient: $recipient, sender: $sender);

        return response()->json([]);
    }
}
