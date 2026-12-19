<?php

use App\Domains\BuilderRankApplications\Data\ApplicationStatus;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BuilderRankApplication;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

it('filters builder rank applications to open or completed applications', function () {
    config(['inertia.ssr.enabled' => false]);

    $reviewer = $this->createStaffAccountWithPermissions([
        WebReviewPermission::BUILD_RANK_APPS_VIEW->value,
    ]);
    $pendingApplication = BuilderRankApplication::factory()->create(['status' => ApplicationStatus::PENDING]);
    $approvedApplication = BuilderRankApplication::factory()->approved()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS, ['status' => 'open']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pendingApplication->id);

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS, ['status' => 'completed']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $approvedApplication->id);
});

it('passes the selected status filter to the builder rank application page', function () {
    config(['inertia.ssr.enabled' => false]);

    $reviewer = $this->createStaffAccountWithPermissions([
        WebReviewPermission::BUILD_RANK_APPS_VIEW->value,
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS, ['status' => 'completed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BuilderRankApplications/BuilderRankApplicationList')
            ->where('filters.status', 'completed')
            ->etc()
        );
});
