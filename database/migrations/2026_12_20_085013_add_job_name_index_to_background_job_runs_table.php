<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('background_job_runs', function (Blueprint $table) {
            $table->index(['job_name', 'completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('background_job_runs', function (Blueprint $table) {
            $table->dropIndex(['job_name', 'completed_at']);
        });
    }
};
