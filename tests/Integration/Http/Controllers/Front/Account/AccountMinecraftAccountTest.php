<?php

namespace Tests\Integration\Http\Controllers\Front\Account;

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;

it('shows linked Minecraft accounts and public profile buttons on the overview', function () {
    $account = Account::factory()->create();
    $firstPlayer = MinecraftPlayer::factory()->for($account)->create(['alias' => 'FirstPlayer']);
    $secondPlayer = MinecraftPlayer::factory()->for($account)->create(['alias' => 'SecondPlayer']);

    $this->actingAs($account);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertOk()
        ->assertSee($firstPlayer->uuid)
        ->assertSee(route(RoutesWebFront::FRONT_PROFILE_SHOW, $firstPlayer->uuid), false)
        ->assertSee($secondPlayer->uuid)
        ->assertSee(route(RoutesWebFront::FRONT_PROFILE_SHOW, $secondPlayer->uuid), false);
});

it('shows an empty state without a public profile link when no Minecraft accounts are linked', function () {
    $account = Account::factory()->create();
    $this->actingAs($account);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertOk()
        ->assertSee('Linked Minecraft accounts')
        ->assertSee('No Minecraft account linked')
        ->assertDontSee('Public profile')
        ->assertDontSee('Badges')
        ->assertDontSee(route(RoutesWebFront::FRONT_ACCOUNT_GAMES), false);
});

it('redirects the old Minecraft accounts route to the overview', function () {
    $this->actingAs(Account::factory()->create());

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_GAMES))
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE));
});

it('shows linked Minecraft accounts without aliases', function () {
    $account = Account::factory()->create();
    $this->actingAs($account);

    $noAliasMcPlayer = MinecraftPlayer::factory()
        ->for($account)
        ->create();
    $noAliasMcPlayer->update(['alias' => null]);

    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertOk()
        ->assertSee($noAliasMcPlayer->uuid)
        ->assertSee('No known name');
});

it('allows an account to unlink its own Minecraft account', function () {
    $account = Account::factory()->create();
    $mcPlayer = MinecraftPlayer::factory()->for($account)->create();
    $this->actingAs($account);

    $this->from(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE, $mcPlayer->id))
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE));

    $this->assertDatabaseHas(MinecraftPlayer::tableName(), [
        'uuid' => $mcPlayer->uuid,
        'account_id' => null,
    ]);
});

it('forbids unlinking another account Minecraft account', function () {
    $account = Account::factory()->create();
    $mcPlayer = MinecraftPlayer::factory()->for($account)->create();
    $this->actingAs(Account::factory()->create());

    $this->delete(route(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE, $mcPlayer->id))
        ->assertForbidden();

    expect($mcPlayer->fresh()->account_id)->toBe($account->id);
});

it('tells the Minecraft servers when an account unlinks its Minecraft account', function () {
    $account = Account::factory()->create();
    $mcPlayer = MinecraftPlayer::factory()->for($account)->create();
    Event::fake([MinecraftPlayerUpdated::class]);

    $this->actingAs($account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE, $mcPlayer->id));

    Event::assertDispatched(MinecraftPlayerUpdated::class, fn (MinecraftPlayerUpdated $event): bool => $event->player->is($mcPlayer));
});

it('forbids unlinking a Minecraft account that has no account', function () {
    $mcPlayer = MinecraftPlayer::factory()->create(['account_id' => null]);

    $this->actingAs(Account::factory()->create())
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE, $mcPlayer->id))
        ->assertForbidden();
});
