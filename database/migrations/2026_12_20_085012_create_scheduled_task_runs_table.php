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
        Schema::create('scheduled_task_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('task_id', 64);
            $table->string('task_name');
            $table->string('status', 20);
            $table->boolean('ran_in_background')->default(false);
            $table->integer('exit_code')->nullable();
            $table->string('exception_class')->nullable();
            $table->dateTime('started_at', 6);
            $table->dateTime('finished_at', 6)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps(6);

            $table->index(['task_id', 'started_at']);
            $table->index(['status', 'finished_at']);
            $table->index('started_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduled_task_runs');
    }
};
