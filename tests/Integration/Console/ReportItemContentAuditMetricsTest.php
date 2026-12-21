<?php

use App\Models\ItemContentVersion;

it('prints the item content audit metrics', function () {
    ItemContentVersion::factory()->create(['content' => 'same content', 'scan_status' => 'clean', 'occurrence_count' => 2]);

    $this->artisan('item-content-audits:metrics')
        ->expectsTable(['Metric', 'Value'], [
            ['Total audit events received', 2],
            ['Unique content versions', 1],
            ['Deduplication ratio', '50.00%'],
            ['Clean content versions', 1],
            ['Flagged content versions', 0],
            ['Expired content bodies', 0],
            ['Approximate content body bytes', 12],
            ['Alerts grouped by deduplication', 0],
        ])
        ->assertSuccessful();
});
