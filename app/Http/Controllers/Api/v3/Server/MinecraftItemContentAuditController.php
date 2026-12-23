<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Domains\MinecraftItemContentModeration\Data\ItemContentType;
use App\Domains\MinecraftItemContentModeration\Services\ItemContentAuditRecorder;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Http\Middleware\RequireServerToken;
use App\Http\Requests\Api\v3\Server\StoreItemContentAuditRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

final class MinecraftItemContentAuditController
{
    public function __construct(
        private readonly ServerEventIdempotency $idempotency,
        private readonly ItemContentAuditRecorder $auditRecorder,
    ) {}

    public function store(StoreItemContentAuditRequest $request): JsonResponse
    {
        $eventId = $request->validated('event_id');
        $validated = $request->validated();
        $validated['content'] = $request->rawContent();
        $validated['metadata'] = $request->rawMetadata();
        $explicitTextFields = $request->rawTextFields();
        $textFields = $explicitTextFields ?? $this->legacyTextFields(
            $validated['content_type'],
            $validated['content'],
            $validated['metadata'],
        );
        $validated['text_fields'] = $textFields;
        $player = $validated['player'];
        $serverId = (int) $request->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE);
        $occurredAt = $this->parseOccurredAt($validated['occurred_at']);

        // The audit is stored in the same transaction as its receipt, and moderation runs later from its own outbox,
        // so the receipt is completed straight away and a retry replays the original 202 response.
        return $this->idempotency->execute(
            scope: $serverId,
            eventType: 'minecraft.item_content_audit',
            eventId: $eventId,
            payload: $validated,
            operation: function () use ($serverId, $eventId, $validated, $textFields, $player, $occurredAt): JsonResponse {
                $this->auditRecorder->record(
                    serverId: $serverId,
                    eventId: $eventId,
                    occurredAt: $occurredAt,
                    playerUuid: $player['uuid'],
                    playerName: $player['name'],
                    contentType: ItemContentType::from($validated['content_type']),
                    content: $validated['content'],
                    textFields: $textFields,
                    metadata: $validated['metadata'],
                );

                return response()->json(['status' => 'accepted'], JsonResponse::HTTP_ACCEPTED);
            },
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, string>
     */
    private function legacyTextFields(string $contentType, string $content, array $metadata): array
    {
        return match ($contentType) {
            'sign' => collect(explode("\n", $content))
                ->mapWithKeys(fn (string $line, int $index): array => ["sign.lines[{$index}]" => $line])
                ->all(),
            'book' => [
                ...collect(explode("\n", $content))
                    ->mapWithKeys(fn (string $page, int $index): array => ["book.pages[{$index}]" => $page])
                    ->all(),
                ...array_filter([
                    'book.title' => $metadata['title'] ?? null,
                    'book.author' => $metadata['author'] ?? null,
                ], fn (mixed $value): bool => is_string($value)),
            ],
            default => ['item.custom_name' => $content],
        };
    }

    private function parseOccurredAt(string $timestamp): CarbonImmutable
    {
        $microsecondPrecision = preg_replace(
            '/\.(\d{6})\d{1,3}(Z|\+00:00)$/',
            '.$1$2',
            $timestamp,
        ) ?? $timestamp;

        return CarbonImmutable::parse($microsecondPrecision)->utc();
    }
}
