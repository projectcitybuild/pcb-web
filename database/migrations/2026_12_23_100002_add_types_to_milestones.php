<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('milestones', function (Blueprint $table) {
            $table->dropUnique(['account_age_years']);
            $table->renameColumn('account_age_years', 'threshold');
            // Every existing milestone is for an account age
            $table->string('type', 30)->default('account_age')->after('id');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->string('type', 30)->comment('What is measured')->change();
            $table->unsignedInteger('threshold')->comment('Amount needed to reach the milestone, in the unit of its type')->change();
            $table->unique(['type', 'threshold']);
        });

        Schema::create('account_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->cascadeOnDelete();
            $table->foreignId('milestone_id')->constrained('milestones')->cascadeOnDelete();
            $table->dateTime('reached_at')->comment('When it was noticed, unless the type knows the exact time');

            $table->unique(['account_id', 'milestone_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_milestones');

        DB::table('milestones')->where('type', '<>', 'account_age')->delete();

        Schema::table('milestones', function (Blueprint $table) {
            $table->dropUnique(['type', 'threshold']);
            $table->dropColumn('type');
            $table->renameColumn('threshold', 'account_age_years');
        });

        Schema::table('milestones', function (Blueprint $table) {
            $table->unsignedSmallInteger('account_age_years')->comment('Account age needed to reach the milestone')->change();
            $table->unique('account_age_years');
        });
    }
};
