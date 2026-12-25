<?php

use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Cosmetic;
use Illuminate\Support\Facades\Event;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    Event::fake([CosmeticsUpdated::class]);
    $this->editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function cosmeticForm(array $overrides = []): array
{
    return [
        'slot' => 'trail',
        'key' => 'test_embers',
        'name' => 'Embers',
        'is_published' => false,
        'settings' => ['particle' => ['type' => 'dust', 'colors' => ['#FFC15E'], 'count' => 2, 'spread' => 0.15, 'speed' => 0]],
        ...$overrides,
    ];
}

it('saves a new cosmetic as a draft, and shows it to players only when it is published', function () {
    $this->actingAs($this->editor)
        ->postJson(route(RoutesWebAdmin::MANAGE_COSMETICS_STORE), cosmeticForm())
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_COSMETICS_INDEX));

    $cosmetic = Cosmetic::where('key', 'trail.test_embers')->sole();
    expect($cosmetic->publishedRevision()->exists())->toBeFalse()
        ->and($cosmetic->latestRevision->author_account_id)->toBe($this->editor->id);
    Event::assertNotDispatched(CosmeticsUpdated::class);

    $this->putJson(route(RoutesWebAdmin::MANAGE_COSMETICS_UPDATE, $cosmetic), cosmeticForm(['name' => 'Hot embers', 'is_published' => true]))
        ->assertRedirect();

    expect($cosmetic->publishedRevision()->sole()->name)->toBe('Hot embers');
    Event::assertDispatchedTimes(CosmeticsUpdated::class, 1);
});

it('does not replace a cosmetic that already has the ID', function () {
    $existing = Cosmetic::factory()->published('Cake')->create(['key' => 'hat.test_cake']);

    $this->actingAs($this->editor)
        ->postJson(route(RoutesWebAdmin::MANAGE_COSMETICS_STORE), cosmeticForm([
            'slot' => 'hat', 'key' => 'test_cake', 'settings' => ['item' => 'barrel'],
        ]))
        ->assertJsonValidationErrors('key');

    expect($existing->revisions()->count())->toBe(1);
});

it('rejects an invalid cosmetic', function (array $overrides, string $field) {
    $this->actingAs($this->editor)
        ->postJson(route(RoutesWebAdmin::MANAGE_COSMETICS_STORE), cosmeticForm($overrides))
        ->assertJsonValidationErrors($field);

    $this->assertDatabaseMissing(Cosmetic::tableName(), ['key' => 'trail.test_embers']);
})->with([
    'unknown type' => [['slot' => 'cape'], 'slot'],
    'ID that PCBridge would not understand' => [['key' => 'Test Embers'], 'key'],
    'settings of another type' => [['settings' => ['item' => 'cake']], 'settings'],
    'too many particles' => [['settings' => ['particle' => ['type' => 'cloud', 'count' => 9, 'spread' => 0, 'speed' => 0]]], 'settings.particle.count'],
]);

it('keeps the spaces between a message and the name of the player', function () {
    $settings = ['before' => '★ ', 'after' => ' is here', 'color' => '#FFFFFF', 'name_color' => '#FFFFFF'];

    $this->actingAs($this->editor)
        ->postJson(route(RoutesWebAdmin::MANAGE_COSMETICS_STORE), cosmeticForm(['slot' => 'join_message', 'settings' => $settings]))
        ->assertRedirect();

    expect(Cosmetic::where('key', 'join_message.test_embers')->sole()->latestRevision->settings)->toEqual($settings);
});

it('lists only the cosmetics of the chosen type', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $rows = $this->actingAs($viewer)->getJson(route(RoutesWebAdmin::MANAGE_COSMETICS_INDEX, ['slot' => 'trail']))->assertOk()->json('data');

    expect(array_unique(array_column($rows, 'slot')))->toBe(['trail']);
});

it('separates viewing cosmetics from editing them', function () {
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);
    $cosmetic = Cosmetic::factory()->published()->create();

    $this->actingAs($viewer)->get(route(RoutesWebAdmin::MANAGE_COSMETICS_INDEX))->assertOk();
    $this->get(route(RoutesWebAdmin::MANAGE_COSMETICS_CREATE))->assertForbidden();
    $this->post(route(RoutesWebAdmin::MANAGE_COSMETICS_STORE), cosmeticForm())->assertForbidden();
    $this->get(route(RoutesWebAdmin::MANAGE_COSMETICS_EDIT, $cosmetic))->assertForbidden();
    $this->put(route(RoutesWebAdmin::MANAGE_COSMETICS_UPDATE, $cosmetic), cosmeticForm())->assertForbidden();
});
