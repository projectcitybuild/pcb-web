<?php

namespace App\Http\Controllers\Api\v3\Players\Social;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Social\Services\SocialAccountResolver;
use App\Domains\Social\UseCases\RemoveFriend;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Players\Social\SocialAccountData;
use App\Models\AccountFriendship;
use Illuminate\Http\JsonResponse;

class MinecraftPlayerFriendController extends ApiController
{
    public function __construct(
        private readonly SocialAccountResolver $resolver,
    ) {}

    /**
     * This player's friends.
     *
     * @response array{data: list<SocialAccountData>}
     */
    public function index(MinecraftUUID $minecraftUUID): JsonResponse
    {
        $account = $this->resolver->actor($minecraftUUID);

        $friendships = AccountFriendship::where('account_id', $account->id)
            ->with('friend.minecraftAccount')
            ->latest()
            ->get();

        return response()->json([
            'data' => $friendships
                ->map(fn (AccountFriendship $friendship) => SocialAccountData::fromAccount($friendship->friend, $friendship->created_at)->toArray())
                ->all(),
        ]);
    }

    public function destroy(
        MinecraftUUID $minecraftUUID,
        string $targetUuid,
        RemoveFriend $removeFriend,
    ): JsonResponse {
        [$account, $friend] = $this->resolver->actorAndTarget($minecraftUUID, new MinecraftUUID($targetUuid));

        $removeFriend->execute($account, $friend);

        return response()->json([]);
    }
}
