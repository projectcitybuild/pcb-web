<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renames server_event_receipts to event_receipts and generalises it so receipts are keyed by provider,
     * scope, event type and event ID.
     *
     * Existing rows are backfilled as provider 'server' with scope set to their server_id. server_id stays
     * as a nullable foreign key so receipts still cascade-delete with their server.
     */
    public function up(): void
    {
        Schema::rename('server_event_receipts', 'event_receipts');

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->string('provider', 32)->nullable()->after('server_id');
            $table->string('scope', 255)->nullable()->after('provider');
        });

        DB::table('event_receipts')->update([
            'provider' => 'server',
            'scope' => DB::raw('CAST(server_id AS CHAR)'),
        ]);

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->string('provider', 32)->nullable(false)->change();
            $table->string('scope', 255)->nullable(false)->change();
            $table->bigInteger('server_id')->unsigned()->nullable()->change();
        });

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->index('server_id', 'event_receipts_server_id_index');
        });

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->dropUnique('server_event_receipts_server_id_event_type_event_id_unique');
            $table->unique(
                ['provider', 'scope', 'event_type', 'event_id'],
                'event_receipts_identity_unique',
            );
            $table->renameIndex('server_event_receipts_recovery_index', 'event_receipts_recovery_index');
            $table->dropForeign('server_event_receipts_server_id_foreign');
            $table->foreign('server_id', 'event_receipts_server_id_foreign')
                ->references('id')->on('servers')->cascadeOnDelete();
        });
    }

    /**
     * Only reversible while every receipt belongs to a server, because the original schema requires a server_id.
     */
    public function down(): void
    {
        if (DB::table('event_receipts')->where('provider', '!=', 'server')->exists()) {
            throw new RuntimeException(
                'Cannot roll back: event_receipts contains non-server receipts. Remove them manually first.',
            );
        }

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->dropForeign('event_receipts_server_id_foreign');
            $table->foreign('server_id', 'server_event_receipts_server_id_foreign')
                ->references('id')->on('servers')->cascadeOnDelete();
            $table->renameIndex('event_receipts_recovery_index', 'server_event_receipts_recovery_index');
            $table->dropUnique('event_receipts_identity_unique');
            $table->unique(
                ['server_id', 'event_type', 'event_id'],
                'server_event_receipts_server_id_event_type_event_id_unique',
            );
        });

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->dropIndex('event_receipts_server_id_index');
        });

        Schema::table('event_receipts', function (Blueprint $table) {
            $table->bigInteger('server_id')->unsigned()->nullable(false)->change();
            $table->dropColumn(['provider', 'scope']);
        });

        Schema::rename('event_receipts', 'server_event_receipts');
    }
};
