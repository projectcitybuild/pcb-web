<?php

use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;

it('stores the token encrypted and only its hash for lookups', function () {
    $serverToken = ServerToken::factory()->create(['token' => 'plaintext-server-token']);

    $row = DB::table('minecraft_server_tokens')->where('id', $serverToken->id)->first();

    expect($row->token)->not->toBe('plaintext-server-token');
    expect($row->token_hash)->toBe(hash('sha256', 'plaintext-server-token'));
    expect(ServerToken::findByToken('plaintext-server-token')?->id)->toBe($serverToken->id);
    expect(ServerToken::findByToken('wrong-token'))->toBeNull();
});

it('decrypts the token for outbound use and keeps the hash in sync when rotated', function () {
    $serverToken = ServerToken::factory()->create(['token' => 'original-token']);

    $serverToken->update(['token' => 'rotated-token']);

    expect($serverToken->fresh()->token)->toBe('rotated-token');
    expect(ServerToken::findByToken('original-token'))->toBeNull();
    expect(ServerToken::findByToken('rotated-token')?->id)->toBe($serverToken->id);
});
