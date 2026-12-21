<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Counts how many times a stale reservation has been recovered, so an event whose processing always fails stops
     * being retried.
     */
    public function up(): void
    {
        Schema::table('event_receipts', function (Blueprint $table) {
            $table->unsignedSmallInteger('recovery_attempts')->default(0)->after('processing_payload');
        });
    }

    public function down(): void
    {
        Schema::table('event_receipts', function (Blueprint $table) {
            $table->dropColumn('recovery_attempts');
        });
    }
};
