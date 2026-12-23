<?php

use App\Models\ItemContentVersion;

it('rejects a content body that does not match its fingerprint', function () {
    $version = ItemContentVersion::factory()->create([
        'content' => 'Original text',
        'content_hash' => hash('sha256', 'Original text'),
        'content_fields' => null,
    ]);

    expect(fn () => $version->update(['content' => 'Edited text']))
        ->toThrow(LogicException::class, 'The content body does not match its stored fingerprint.');
    $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $version->id, 'content' => 'Original text']);
});

it('rejects changes to the version identity', function () {
    $version = ItemContentVersion::factory()->create();

    expect(fn () => $version->update(['content_type' => 'sign']))
        ->toThrow(LogicException::class, 'Item content version identity is immutable.');
});

it('rejects changes to a completed scan result', function () {
    $version = ItemContentVersion::factory()->create(['scan_status' => 'flagged', 'severity' => 'high']);

    expect(fn () => $version->update(['scan_status' => 'clean', 'findings' => [], 'severity' => null]))
        ->toThrow(LogicException::class, 'A completed item content scan result is immutable.');
    $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $version->id, 'scan_status' => 'flagged']);
});

it('allows the body of a scanned version to expire', function () {
    $version = ItemContentVersion::factory()->create(['scan_status' => 'clean', 'content_fields' => null]);

    $version->update(['content' => null, 'body_expired_at' => now()]);

    $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $version->id, 'content' => null]);
});

it('cannot be deleted', function () {
    $version = ItemContentVersion::factory()->create();

    expect(fn () => $version->delete())
        ->toThrow(LogicException::class, 'Item content versions are retained as audit evidence.');
    $this->assertModelExists($version);
});

it('can update a factory version created with text fields', function () {
    $version = ItemContentVersion::factory()->create([
        'content' => 'Page one',
        'content_fields' => ['book.title' => 'Title', 'book.pages[0]' => 'Page one'],
    ]);

    $version->update(['occurrence_count' => 2]);

    $this->assertDatabaseHas('minecraft_item_content_versions', ['id' => $version->id, 'occurrence_count' => 2]);
});
