<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minecraft_server_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('minecraft_servers')->cascadeOnDelete();
            $table->string('type');
            $table->string('key')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['server_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minecraft_server_events');
    }
};
