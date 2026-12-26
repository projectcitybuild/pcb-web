<?php

use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerNicknameChange;
use Illuminate\Support\Str;

describe('nickname change ingestion', function () {
    it('requires a server token', function () {
        $player = MinecraftPlayer::factory()->create(['nickname' => 'OldName']);

        $this->postJson('http://api.localhost/v3/server/players/nickname-changes', [
            'uuid' => $player->uuid,
            'new_nickname' => 'CityBuilder',
        ])->assertUnauthorized();

        expect($player->refresh()->nickname)->toBe('OldName');
        $this->assertDatabaseCount(MinecraftPlayerNicknameChange::class, 0);
    });

    it('updates the current nickname and stores its history', function () {
        $this->freezeTime(function ($now) {
            $now->setMicroseconds(0);
            $player = MinecraftPlayer::factory()->create(['nickname' => 'OldName']);

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/players/nickname-changes', [
                    'uuid' => $player->uuid,
                    'new_nickname' => 'CityBuilder',
                ])
                ->assertNoContent();

            $player->refresh();
            expect($player->nickname)->toBe('CityBuilder');

            $nicknameChange = MinecraftPlayerNicknameChange::query()->firstOrFail();
            expect($nicknameChange->player_id)->toBe($player->id);
            expect($nicknameChange->new_nickname)->toBe('CityBuilder');
            expect($nicknameChange->changed_at->toDateTimeString())->toBe($now->toDateTimeString());
        });
    });

    it('records nickname removal and clears the current nickname', function () {
        $player = MinecraftPlayer::factory()->create(['nickname' => 'CityBuilder']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/players/nickname-changes', [
                'uuid' => $player->uuid,
            ])
            ->assertNoContent();

        expect($player->refresh()->nickname)->toBeNull();
        expect(MinecraftPlayerNicknameChange::query()->firstOrFail()->new_nickname)->toBeNull();
    });

    it('rejects invalid input with 422 without recording a change', function (array $payload, string $invalidField) {
        $player = MinecraftPlayer::factory()->create(['nickname' => 'OldName']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/players/nickname-changes', [
                'uuid' => $player->uuid,
                'new_nickname' => 'CityBuilder',
                ...$payload,
            ])
            ->assertInvalid([$invalidField]);

        expect($player->refresh()->nickname)->toBe('OldName');
        $this->assertDatabaseCount(MinecraftPlayerNicknameChange::class, 0);
    })->with([
        'invalid uuid' => [['uuid' => 'invalid'], 'uuid'],
        'nickname over 191 characters' => [['new_nickname' => str_repeat('x', 192)], 'new_nickname'],
    ]);

    it('returns 404 for an unknown player without recording a change', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/players/nickname-changes', [
                'uuid' => (string) Str::uuid(),
                'new_nickname' => 'CityBuilder',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount(MinecraftPlayerNicknameChange::class, 0);
    });
});
