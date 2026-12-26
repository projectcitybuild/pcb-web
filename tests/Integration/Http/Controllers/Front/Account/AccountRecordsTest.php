<?php

namespace Tests\Integration\Http\Controllers\Front\Account;

use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_RECORDS))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('shows empty states when the account has no applications or appeals', function () {
    $this->actingAs(Account::factory()->create());

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_RECORDS))
        ->assertOk()
        ->assertSee('No applications yet')
        ->assertSee('No appeals yet');
});

it('lists only the signed-in account builder rank applications', function () {
    $account = Account::factory()->create();
    $ownApplication = BuilderRankApplication::factory()->for($account)->approved()->create(['minecraft_alias' => 'OwnBuilder']);
    $otherApplication = BuilderRankApplication::factory()->create(['minecraft_alias' => 'OtherBuilder']);
    $this->actingAs($account);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_RECORDS))
        ->assertOk()
        ->assertSee('OwnBuilder')
        ->assertSee(ApplicationStatus::APPROVED->humanReadable())
        ->assertSee(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $ownApplication), false)
        ->assertDontSee('OtherBuilder')
        ->assertDontSee(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $otherApplication), false);
});

it('lists only the signed-in account ban appeals', function () {
    $account = Account::factory()->create();
    $ownAppeal = BanAppeal::factory()->create([
        'account_id' => $account->id,
        'minecraft_uuid' => '069a79f444e94726a5befca90e38aaf5',
    ]);
    $otherAppeal = BanAppeal::factory()->create([
        'account_id' => Account::factory()->create()->id,
        'minecraft_uuid' => '853c80ef3c3749fdaa49938b674adae6',
    ]);
    $this->actingAs($account);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_RECORDS))
        ->assertOk()
        ->assertSee('069a79f444e94726a5befca90e38aaf5')
        ->assertSee(route(RoutesWebFront::FRONT_APPEAL_SHOW, $ownAppeal), false)
        ->assertDontSee('853c80ef3c3749fdaa49938b674adae6')
        ->assertDontSee(route(RoutesWebFront::FRONT_APPEAL_SHOW, $otherAppeal), false);
});

it('escapes builder rank application details', function () {
    $account = Account::factory()->create();
    BuilderRankApplication::factory()->for($account)->create([
        'build_location' => '<script>alert("xss")</script>',
    ]);
    $this->actingAs($account);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_RECORDS))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});
