<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stores a SHA-256 hash of each token for authentication lookups and
     * encrypts the token itself so the web app can still send it to game servers.
     */
    public function up(): void
    {
        Schema::table('server_tokens', function (Blueprint $table) {
            $table->string('token_hash', 64)->nullable()->after('token');
            $table->dropIndex('server_tokens_token_index');
            $table->text('token')->change();
        });

        DB::table('server_tokens')->orderBy('id')->chunkById(100, function ($tokens) {
            foreach ($tokens as $serverToken) {
                DB::table('server_tokens')
                    ->where('id', $serverToken->id)
                    ->update([
                        'token_hash' => hash('sha256', $serverToken->token),
                        'token' => Crypt::encryptString($serverToken->token),
                    ]);
            }
        });

        Schema::table('server_tokens', function (Blueprint $table) {
            $table->string('token_hash', 64)->nullable(false)->change();
            $table->index('token_hash');
        });
    }

    public function down(): void
    {
        DB::table('server_tokens')->orderBy('id')->chunkById(100, function ($tokens) {
            foreach ($tokens as $serverToken) {
                DB::table('server_tokens')
                    ->where('id', $serverToken->id)
                    ->update(['token' => Crypt::decryptString($serverToken->token)]);
            }
        });

        Schema::table('server_tokens', function (Blueprint $table) {
            $table->dropIndex(['token_hash']);
            $table->dropColumn('token_hash');
            $table->string('token', 191)->change();
            $table->index('token');
        });
    }
};
