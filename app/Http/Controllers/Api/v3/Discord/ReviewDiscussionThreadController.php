<?php

namespace App\Http\Controllers\Api\v3\Discord;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionIngestionService;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\v3\Discord\UpdateReviewDiscussionThreadRequest;
use Illuminate\Http\JsonResponse;

final class ReviewDiscussionThreadController extends ApiController
{
    public function update(
        UpdateReviewDiscussionThreadRequest $request,
        string $threadId,
        ReviewDiscussionIngestionService $ingestion,
    ): JsonResponse {
        $discussion = $ingestion->findDiscussionForThread(
            threadId: $threadId,
            guildId: $request->validated('guild_id'),
            parentChannelId: $request->validated('parent_channel_id'),
        );

        $discussion = $ingestion->updateThreadStatus(
            $discussion,
            ReviewDiscussionStatus::from($request->validated('status')),
        );

        return response()->json(['status' => $discussion->status->value]);
    }
}
