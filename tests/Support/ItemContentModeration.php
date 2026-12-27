<?php

namespace Tests\Support;

use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use Blaspsoft\Blasp\Core\Result;
use Blaspsoft\Blasp\Facades\Blasp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builders for item content moderation tests.
 */
final class ItemContentModeration
{
    public const string ENDPOINT = 'http://api.localhost/v3/server/ingest/item-content';

    /**
     * A valid item content audit request body.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function payload(array $overrides = []): array
    {
        return array_replace([
            'event_id' => (string) Str::uuid(),
            'occurred_at' => '2026-12-01T00:00:00.123456789Z',
            'player' => [
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'name' => 'ExamplePlayer',
            ],
            'content_type' => 'book',
            'content' => 'Original item text',
            'metadata' => [
                'page_count' => 1,
                'title' => 'Field notes',
                'author' => 'ExamplePlayer',
            ],
        ], $overrides);
    }

    /**
     * Makes Blasp report one profane word of the given severity for each exact text, and nothing for other text.
     *
     * @param  array<string, string>  $textToSeverity
     */
    public static function fakeBlaspDetections(array $textToSeverity): void
    {
        $responses = [];
        foreach ($textToSeverity as $text => $severity) {
            $responses[$text] = Result::fromArray([
                'original' => $text,
                'clean' => $text,
                'score' => 10,
                'words' => [[
                    'text' => 'profanity',
                    'base' => 'profanity',
                    'severity' => $severity,
                    'position' => 0,
                    'length' => 9,
                    'language' => 'english',
                ]],
            ]);
        }

        Blasp::fake($responses);
    }

    /**
     * An audit and its outbox entry. Without an existing version, the audit gets a new legacy (no content_fields)
     * book version with the given text.
     *
     * @param  array<string, mixed>  $outbox
     * @param  array<string, mixed>  $version
     * @param  array<string, mixed>  $audit
     */
    public static function auditWithOutbox(
        array $outbox = [],
        array $version = [],
        array $audit = [],
        string $content = 'Original item text',
        ?ItemContentVersion $existingVersion = null,
    ): ItemContentAudit {
        $contentVersion = $existingVersion ?? ItemContentVersion::factory()->create([
            'content' => $content,
            'content_hash' => hash('sha256', $content),
            'content_fields' => null,
            ...$version,
        ]);
        $createdAudit = ItemContentAudit::factory()->create([
            'server_id' => $contentVersion->server_id,
            'content_version_id' => $contentVersion->id,
            'object_type' => $contentVersion->content_type->value,
            'moderation_status' => 'pending',
            ...$audit,
        ]);

        DB::table('minecraft_item_content_moderation_outbox')->insert([
            'audit_id' => $createdAudit->id,
            'status' => 'pending',
            'attempt_count' => 0,
            'next_attempt_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
            ...$outbox,
        ]);

        return $createdAudit;
    }

    public static function outbox(string $auditId): object
    {
        return DB::table('minecraft_item_content_moderation_outbox')->where('audit_id', $auditId)->sole();
    }
}
