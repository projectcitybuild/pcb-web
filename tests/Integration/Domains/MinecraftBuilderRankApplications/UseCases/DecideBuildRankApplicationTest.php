<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\MinecraftBuilderRankApplications\UseCases\ApproveBuildRankApplication;
use App\Domains\MinecraftBuilderRankApplications\UseCases\DenyBuildRankApplication;
use App\Models\BuilderRankApplication;
use App\Models\Role;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Bus::fake([SyncDiscordRoleJob::class]);
});

it('locks the application row while deciding', function (string $decision) {
    $application = BuilderRankApplication::factory()->create();
    $role = Role::factory()->create(['role_type' => 'build']);
    $lockingQueries = 0;
    DB::listen(function (QueryExecuted $query) use (&$lockingQueries) {
        if (str_contains($query->sql, '`minecraft_builder_rank_applications`') && str_ends_with($query->sql, 'for update')) {
            $lockingQueries++;
        }
    });

    $decision === 'approve'
        ? app(ApproveBuildRankApplication::class)->execute($application->id, $role->id)
        : app(DenyBuildRankApplication::class)->execute($application->id, 'Not this time');

    expect($lockingQueries)->toBe(1);
})->with(['approve', 'deny']);
