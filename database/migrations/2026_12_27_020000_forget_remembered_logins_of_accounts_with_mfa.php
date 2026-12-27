<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Logins are now remembered after the 2FA code is accepted, so the ones that were remembered before that have to be
     * done again.
     */
    public function up(): void
    {
        DB::table('accounts')
            ->where('is_totp_enabled', true)
            ->update(['remember_token' => null]);
    }

    /**
     * The tokens cannot be restored.
     */
    public function down(): void {}
};
