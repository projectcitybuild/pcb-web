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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
        });

        Schema::create('trophies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events');
            $table->string('event_name')->nullable()->comment('Only for a trophy whose event is not in the events table');
            $table->unsignedSmallInteger('placement')->nullable()->comment('1 for first place. Null if the trophy is not for a placement');
            $table->date('awarded_on')->nullable()->comment('Null if the date is not known');
            $table->timestamps();
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->string('display_name');
            $table->string('unicode_icon');
            $table->unsignedSmallInteger('account_age_years')->unique()->comment('Account age needed to reach the milestone');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('milestones');
        Schema::dropIfExists('trophies');
        Schema::dropIfExists('events');
    }
};
