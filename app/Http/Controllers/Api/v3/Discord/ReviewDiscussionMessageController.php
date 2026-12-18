<?php

namespace App\Http\Controllers\Api\v3\Discord;

use App\Domains\ReviewDiscussions\Services\ReviewDiscussionIngestionService;
use App\Http\Controllers\ApiController;
use App\Http\Requests\Api\v3\Discord\UpsertReviewDiscussionMessageRequest;
use App\Models\ReviewDiscussion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class ReviewDiscussionMessageController extends ApiController
{
    public function upsert(
        UpsertReviewDiscussionMessageRequest $request,
        string $threadId,
        string $messageId,
        ReviewDiscussionIngestionService $ingestion,
    ): JsonResponse {
        $discussion = $ingestion->findDiscussionForThread(
            $threadId,
            $request->validated('guild_id'),
            $request->validated('parent_channel_id'),
        );

        $message = $ingestion->upsertMessage($discussion, $messageId, $request->validated());

        return response()->json(['id' => $message->external_message_id, 'deleted' => $message->isDeleted()]);
    }

    public function destroy(string $threadId, string $messageId, ReviewDiscussionIngestionService $ingestion): Response
    {
        $discussion = ReviewDiscussion::query()
            ->forExternalThread(ReviewDiscussion::PROVIDER_DISCORD, $threadId)
            ->firstOrFail();

        $ingestion->markMessageDeleted($discussion, $messageId);

        return response()->noContent();
    }
}
