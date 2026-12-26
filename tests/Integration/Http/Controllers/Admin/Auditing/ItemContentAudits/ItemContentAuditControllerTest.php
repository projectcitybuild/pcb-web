<?php

use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\ItemContentAudit;
use App\Models\ItemContentVersion;
use Illuminate\Support\Str;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

/**
 * @param  array<string, string>|null  $fields
 * @param  list<array<string, mixed>>  $findings
 * @param  array<string, mixed>  $versionOverrides
 * @param  array<string, mixed>  $auditOverrides
 */
function createItemContentAuditRecord(
    ?string $content,
    string $moderationStatus,
    ?array $fields,
    array $findings = [],
    array $versionOverrides = [],
    array $auditOverrides = [],
): ItemContentAudit {
    $version = ItemContentVersion::factory()->create([
        'content' => $content,
        'content_fields' => $fields,
        'scan_status' => $moderationStatus,
        'severity' => $findings[0]['severity'] ?? null,
        'findings' => $findings,
        ...$versionOverrides,
    ]);

    return ItemContentAudit::query()->create([
        'id' => (string) Str::uuid(),
        'server_id' => $version->server_id,
        'event_id' => (string) Str::uuid(),
        'occurred_at' => now(),
        'player_uuid' => '123e4567-e89b-12d3-a456-426614174000',
        'player_name' => 'ExamplePlayer',
        'content_version_id' => $version->id,
        'object_type' => $version->content_type->value,
        'metadata' => [],
        'moderation_status' => $moderationStatus,
        ...$auditOverrides,
    ]);
}

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('does not expose retained item content to non-administrative staff', function () {
    $this->actingAs($this->staffAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX))
        ->assertForbidden();
});

it('lists retained content newest first and hides events whose body has expired', function () {
    $this->travelTo('2026-12-08 14:00:00');
    $older = createItemContentAuditRecord('Older text', 'clean', ['item.custom_name' => 'Older text'], auditOverrides: [
        'occurred_at' => now()->subDays(2),
    ]);
    $newer = createItemContentAuditRecord('Newer text', 'flagged', ['book.pages[0]' => 'Newer text'], [[
        'field_path' => 'book.pages[0]',
        'category' => 'hate',
        'severity' => 'high',
    ]], auditOverrides: ['occurred_at' => now()->subDay()]);
    createItemContentAuditRecord(null, 'clean', null, versionOverrides: ['body_expired_at' => now()]);

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('ItemContentAudits/ItemContentAuditList')
            ->where('records.total', 2)
            ->where('records.data.0.id', $newer->id)
            ->where('records.data.0.occurred_at', '2026-12-07T14:00:00+00:00')
            ->where('records.data.0.player', ['uuid' => '123e4567-e89b-12d3-a456-426614174000', 'name' => 'ExamplePlayer'])
            ->where('records.data.0.moderation_status', 'flagged')
            ->where('records.data.0.severity', 'high')
            ->where('records.data.0.content_fields', ['book.pages[0]' => 'Newer text'])
            ->where('records.data.0.findings.0.category', 'hate')
            ->where('records.data.1.id', $older->id)
            ->where('records.data.1.severity', null)
            ->where('contentTypes', ['sign', 'book', 'item_rename', 'mail'])
        );
});

it('filters retained content by each search field', function (array $filters) {
    $this->travelTo('2026-12-08 14:00:00');
    $matching = createItemContentAuditRecord(
        'Matching book page',
        'flagged',
        ['book.pages[0]' => 'Matching book page', 'book.title' => 'Searchable title'],
        [['field_path' => 'book.title', 'category' => 'harassment', 'severity' => 'critical']],
        auditOverrides: [
            'player_uuid' => '123e4567-e89b-12d3-a456-426614174099',
            'player_name' => 'MatchingPlayer',
            'occurred_at' => now()->subDays(3),
        ],
    );
    createItemContentAuditRecord(
        'Other sign text',
        'clean',
        ['sign.lines[0]' => 'Other sign text'],
        versionOverrides: ['content_type' => 'sign'],
        auditOverrides: ['player_name' => 'OtherPlayer', 'occurred_at' => now()->subDays(10)],
    );

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX, $filters))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('records.total', 1)
            ->where('records.data.0.id', $matching->id)
            ->where('filters.'.array_key_first($filters), (string) reset($filters))
        );
})->with([
    'exact player UUID' => [['player' => '123e4567-e89b-12d3-a456-426614174099']],
    'partial player name' => [['player' => 'Matching']],
    'from date' => [['from' => '2026-12-04']],
    'date range' => [['from' => '2026-12-05', 'to' => '2026-12-05']],
    'content type' => [['content_type' => 'book']],
    'moderation status' => [['moderation_status' => 'flagged']],
    'severity' => [['severity' => 'critical']],
    'finding category' => [['category' => 'harassment']],
    'content body' => [['content' => 'book page']],
    'content field' => [['content' => 'Searchable title']],
]);

it('filters by a finding category that contains a slash', function () {
    $matching = createItemContentAuditRecord(
        'Threatening text',
        'flagged',
        ['item.custom_name' => 'Threatening text'],
        [['field_path' => 'item.custom_name', 'category' => 'harassment/threatening', 'severity' => 'high']],
    );
    createItemContentAuditRecord(
        'Harassing text',
        'flagged',
        ['item.custom_name' => 'Harassing text'],
        [['field_path' => 'item.custom_name', 'category' => 'harassment', 'severity' => 'high']],
    );
    createItemContentAuditRecord(
        'Similar category text',
        'flagged',
        ['item.custom_name' => 'Similar category text'],
        [['field_path' => 'item.custom_name', 'category' => 'harassment/threateningXextra', 'severity' => 'high']],
    );

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX, ['category' => 'harassment/threatening']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('records.total', 1)
            ->where('records.data.0.id', $matching->id)
        );
});

it('treats an underscore in the category filter literally', function () {
    createItemContentAuditRecord(
        'Self harm text',
        'flagged',
        ['item.custom_name' => 'Self harm text'],
        [['field_path' => 'item.custom_name', 'category' => 'self-harm', 'severity' => 'high']],
    );

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX, ['category' => 'self_harm']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('records.total', 0));
});

it('derives content fields for legacy versions without stored fields', function (
    string $contentType,
    string $content,
    array $metadata,
    array $expectedFields,
) {
    createItemContentAuditRecord(
        $content,
        'clean',
        null,
        versionOverrides: ['content_type' => $contentType],
        auditOverrides: ['object_type' => $contentType, 'metadata' => $metadata],
    );

    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('records.data.0.content_fields', $expectedFields));
})->with([
    'sign' => ['sign', "first\nsecond", [], ['sign.lines[0]' => 'first', 'sign.lines[1]' => 'second']],
    'book' => ['book', 'page one', ['title' => 'Notes', 'author' => 'Builder'], [
        'book.pages[0]' => 'page one',
        'book.title' => 'Notes',
        'book.author' => 'Builder',
    ]],
    'item rename' => ['item_rename', 'Shiny sword', [], ['item.custom_name' => 'Shiny sword']],
]);

it('rejects invalid filters', function (array $filters, string $field) {
    $this->actingAs($this->adminAccount())
        ->from(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX))
        ->get(route(RoutesWebAdmin::AUDITING_ITEM_CONTENT_AUDITS_INDEX, $filters))
        ->assertInvalid([$field]);
})->with([
    'end date before start date' => [['from' => '2026-12-05', 'to' => '2026-12-04'], 'to'],
    'category with SQL wildcard characters' => [['category' => 'hate%"'], 'category'],
    'unknown severity' => [['severity' => 'urgent'], 'severity'],
    'unknown content type' => [['content_type' => 'map'], 'content_type'],
]);
