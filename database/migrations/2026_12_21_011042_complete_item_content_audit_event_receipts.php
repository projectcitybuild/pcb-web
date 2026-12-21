<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Item content audit receipts used to be reserved and never completed, so a retried event reported itself as
     * processing forever. The audits they reserved were already stored, so the receipts are completed with the
     * response a new event now returns.
     */
    public function up(): void
    {
        DB::table('event_receipts')
            ->where('provider', 'server')
            ->where('event_type', 'minecraft.item_content_audit')
            ->whereNull('response_body')
            ->update([
                'processing_payload' => null,
                'response_body' => '{"status":"accepted"}',
                'response_status' => 202,
            ]);
    }

    /**
     * Completed receipts are still valid under the earlier code, which replays any completed receipt.
     */
    public function down(): void {}
};
