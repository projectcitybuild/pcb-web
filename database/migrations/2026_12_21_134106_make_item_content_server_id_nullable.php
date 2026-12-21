<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Player mail is scanned with the same moderation pipeline as item content, but mail can be sent from the
     * website and is not tied to a server, so its audits and content versions are stored without one.
     */
    public function up(): void
    {
        Schema::table('item_content_versions', function (Blueprint $table) {
            $table->unsignedBigInteger('server_id')->nullable()->change();
        });

        Schema::table('item_content_audits', function (Blueprint $table) {
            $table->unsignedBigInteger('server_id')->nullable()->change();
        });
    }

    /**
     * Fails while any audit or content version without a server, such as scanned mail, is still stored.
     */
    public function down(): void
    {
        Schema::table('item_content_audits', function (Blueprint $table) {
            $table->unsignedBigInteger('server_id')->nullable(false)->change();
        });

        Schema::table('item_content_versions', function (Blueprint $table) {
            $table->unsignedBigInteger('server_id')->nullable(false)->change();
        });
    }
};
