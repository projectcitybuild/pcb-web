<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftBuild;
use App\Models\MinecraftBuildVote;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\DB;

/**
 * Counts a vote from another request, right after the next request loads the build.
 */
function countVoteOnceBuildIsLoaded(): void
{
    $counted = false;

    MinecraftBuild::retrieved(function (MinecraftBuild $build) use (&$counted): void {
        if (! $counted) {
            $counted = true;
            DB::table('minecraft_builds')->where('id', $build->id)->increment('votes');
        }
    });
}

describe('store', function () {
    it('rejects voting without a server token', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 0]);
        $voter = MinecraftPlayer::factory()->create();

        $this->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
            'player_uuid' => $voter->uuid,
        ])->assertUnauthorized();

        expect($build->refresh()->votes)->toBe(0);
        expect(MinecraftBuildVote::count())->toBe(0);
    });

    it('requires a valid player uuid', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => 'not-a-uuid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['player_uuid' => 'not-a-uuid is not a valid Minecraft UUID']);
    });

    it('records a vote and increments the build vote count', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 2]);
        $voter = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertCreated()
            ->assertJsonPath('id', $build->id)
            ->assertJsonPath('votes', 3);

        expect($build->refresh()->votes)->toBe(3);
        $this->assertDatabaseHas(MinecraftBuildVote::class, [
            'player_id' => $voter->id,
            'build_id' => $build->id,
        ]);
    });

    it('keeps a vote that another player casts at the same time', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 2]);
        $voter = MinecraftPlayer::factory()->create();
        countVoteOnceBuildIsLoaded();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertCreated()
            ->assertJsonPath('votes', 4);

        expect($build->refresh()->votes)->toBe(4);
    });

    it('creates the voting player when the uuid is unknown', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 0]);
        $uuid = MinecraftUUID::random();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $uuid->full(),
                'alias' => 'NewVoter',
            ])
            ->assertCreated();

        $voter = MinecraftPlayer::whereUuid($uuid)->sole();
        expect($voter->alias)->toBe('NewVoter');
        $this->assertDatabaseHas(MinecraftBuildVote::class, [
            'player_id' => $voter->id,
            'build_id' => $build->id,
        ]);
    });

    it('rejects a vote for the players own build', function () {
        $owner = MinecraftPlayer::factory()->create();
        $build = MinecraftBuild::factory()->for($owner, 'player')->create(['votes' => 0]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $owner->uuid,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['error' => 'You cannot vote for your own build']);

        expect($build->refresh()->votes)->toBe(0);
        expect(MinecraftBuildVote::count())->toBe(0);
    });

    it('rejects a second vote from the same player', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 1]);
        $voter = MinecraftPlayer::factory()->create();
        MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $build->id]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['error' => 'You have already voted for this build']);

        expect($build->refresh()->votes)->toBe(1);
        expect(MinecraftBuildVote::count())->toBe(1);
    });

    it('allows the same player to vote for different builds', function () {
        $voter = MinecraftPlayer::factory()->create();
        $votedBuild = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 1]);
        MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $votedBuild->id]);
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 0]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertCreated();

        expect($build->refresh()->votes)->toBe(1);
        expect($votedBuild->refresh()->votes)->toBe(1);
    });
});

describe('destroy', function () {
    it('removes the vote and decrements the build vote count', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 2]);
        $voter = MinecraftPlayer::factory()->create();
        $vote = MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $build->id]);
        $otherVoter = MinecraftPlayer::factory()->create();
        $otherVote = MinecraftBuildVote::create(['player_id' => $otherVoter->id, 'build_id' => $build->id]);

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertOk()
            ->assertJsonPath('votes', 1);

        expect($build->refresh()->votes)->toBe(1);
        $this->assertModelMissing($vote);
        $this->assertModelExists($otherVote);
    });

    it('keeps a vote that another player casts at the same time', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 2]);
        $voter = MinecraftPlayer::factory()->create();
        MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $build->id]);
        countVoteOnceBuildIsLoaded();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertOk()
            ->assertJsonPath('votes', 2);

        expect($build->refresh()->votes)->toBe(2);
    });

    it('rejects removing a vote that was never cast', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 1]);
        $voter = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => $voter->uuid,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['error' => 'You have not voted for this build']);

        expect($build->refresh()->votes)->toBe(1);
    });

    it('rejects removing a vote without a server token', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 1]);
        $voter = MinecraftPlayer::factory()->create();
        $vote = MinecraftBuildVote::create(['player_id' => $voter->id, 'build_id' => $build->id]);

        $this->deleteJson("http://api.localhost/v3/builds/{$build->id}/vote", [
            'player_uuid' => $voter->uuid,
        ])->assertUnauthorized();

        $this->assertModelExists($vote);
        expect($build->refresh()->votes)->toBe(1);
    });

    it('rejects removing a vote for an unknown player', function () {
        $build = MinecraftBuild::factory()->for(MinecraftPlayer::factory(), 'player')->create(['votes' => 1]);

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/builds/{$build->id}/vote", [
                'player_uuid' => MinecraftUUID::random()->full(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['error' => 'You have not voted for this build']);
    });
});
