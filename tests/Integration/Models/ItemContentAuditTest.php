<?php

use App\Models\ItemContentAudit;
use App\Models\SecurityAlert;

it('allows only moderation results to change on an audit', function () {
    $audit = ItemContentAudit::factory()->create(['moderation_status' => 'pending']);
    $alert = SecurityAlert::factory()->create();

    $audit->update(['moderation_status' => 'flagged', 'security_alert_id' => $alert->id]);

    $this->assertDatabaseHas('minecraft_item_content_audits', [
        'id' => $audit->id,
        'moderation_status' => 'flagged',
        'security_alert_id' => $alert->id,
    ]);
    expect($audit->fresh()->securityAlert->is($alert))->toBeTrue();
});

it('rejects changes to the original audit data', function (string $attribute, mixed $value) {
    $audit = ItemContentAudit::factory()->create(['player_name' => 'ExamplePlayer']);

    expect(fn () => $audit->update([$attribute => $value]))
        ->toThrow(LogicException::class, 'Original item content audit data is immutable.');
    $this->assertDatabaseHas('minecraft_item_content_audits', ['id' => $audit->id, 'player_name' => 'ExamplePlayer']);
})->with([
    'player name' => ['player_name', 'Edited name'],
    'metadata' => ['metadata', ['page_count' => 2]],
    'occurred at' => ['occurred_at', '2020-01-01 00:00:00'],
]);

it('cannot be deleted', function () {
    $audit = ItemContentAudit::factory()->create();

    expect(fn () => $audit->delete())
        ->toThrow(LogicException::class, 'Item content audit records are append-only.');
    $this->assertModelExists($audit);
});
