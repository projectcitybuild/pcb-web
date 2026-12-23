<?php

namespace App\Http\Controllers\Api\v3\Discord;

use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\v3\Discord\StoreReviewDiscussionAssociationRequest;
use App\Models\BuilderRankApplication;
use App\Models\StaffApplication;
use Illuminate\Http\JsonResponse;
use LogicException;

final class ReviewDiscussionAssociationController extends ApiController
{
    /**
     * Links an existing Discord thread (for example one created before discussions were recorded) to its subject.
     */
    public function store(StoreReviewDiscussionAssociationRequest $request, ReviewDiscussionService $reviewDiscussionService): JsonResponse
    {
        $subject = match ($request->validated('discussable_type')) {
            (new BuilderRankApplication)->getMorphClass() => BuilderRankApplication::findOrFail($request->validated('discussable_id')),
            (new StaffApplication)->getMorphClass() => StaffApplication::findOrFail($request->validated('discussable_id')),
            default => throw new LogicException('The request only allows the types above'),
        };

        $discussion = $reviewDiscussionService->associateExistingThread(
            subject: $subject,
            purpose: $request->validated('purpose'),
            guildId: $request->validated('guild_id'),
            parentChannelId: $request->validated('parent_channel_id'),
            threadId: $request->validated('thread_id'),
            starterMessageId: $request->validated('starter_message_id'),
        );

        return response()->json(['id' => $discussion->id, 'status' => $discussion->status->value]);
    }
}
