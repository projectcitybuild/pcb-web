<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftPlayer;
use App\Models\PlayerWarning;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

function warningRoute(string $action, mixed $parameters = []): string
{
    return route(RoutesWebAdmin::MANAGE_WARNINGS->value.'.'.$action, $parameters);
}

/**
 * @return array<string, mixed>
 */
function warningPayload(array $overrides = []): array
{
    return [
        'warned_uuid' => MinecraftUUID::random()->trimmed(),
        'warned_alias' => 'Rulebreaker',
        'warner_uuid' => MinecraftUUID::random()->trimmed(),
        'warner_alias' => 'Moderator',
        'reason' => 'Spamming chat',
        'additional_info' => 'Three times in an hour',
        'created_at' => '2026-03-01 12:00:00',
        ...$overrides,
    ];
}

it('redirects a guest to the login page', function () {
    $this->get(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('refuses the warning list without the view permission', function () {
    $staff = $this->createStaffAccountWithPermissions([]);

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
        ->assertForbidden();
});

it('lists warnings newest first as JSON', function () {
    $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);
    $older = PlayerWarning::factory()->withPlayers()->create(['created_at' => '2026-01-01 00:00:00']);
    $newer = PlayerWarning::factory()->withPlayers()->create(['created_at' => '2026-02-01 00:00:00']);

    $this->actingAs($manager)
        ->getJson(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id);
});

it('renders the create page for an editor and refuses it otherwise', function () {
    config(['inertia.ssr.enabled' => false]);
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);
    $editor = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);

    $this->actingAs($viewer)->get(warningRoute('create'))->assertForbidden();

    $this->actingAs($editor)
        ->get(warningRoute('create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Warnings/WarningCreate'));
});

describe('store', function () {
    it('refuses to create a warning without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);

        $this->actingAs($staff)->post(warningRoute('store'), warningPayload())->assertForbidden();

        $this->assertDatabaseCount(PlayerWarning::tableName(), 0);
    });

    it('requires the warning fields', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);

        $this->actingAs($manager)
            ->post(warningRoute('store'), [])
            ->assertInvalid([
                'warned_uuid' => 'The warned uuid field is required.',
                'warned_alias' => 'The warned alias field is required.',
                'warner_uuid' => 'The warner uuid field is required.',
                'warner_alias' => 'The warner alias field is required.',
                'reason' => 'The reason field is required.',
                'created_at' => 'The created at field is required.',
            ]);

        $this->assertDatabaseCount(PlayerWarning::tableName(), 0);
    });

    it('rejects invalid player UUIDs', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);

        $this->actingAs($manager)
            ->post(warningRoute('store'), warningPayload(['warned_uuid' => 'bad-warned', 'warner_uuid' => 'bad-warner']))
            ->assertInvalid([
                'warned_uuid' => 'bad-warned is not a valid Minecraft UUID',
                'warner_uuid' => 'bad-warner is not a valid Minecraft UUID',
            ]);
    });

    it('creates an unacknowledged warning with a weight of one for new players', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);
        $payload = warningPayload(['weight' => 5, 'is_acknowledged' => true]);

        $this->actingAs($manager)
            ->post(warningRoute('store'), $payload)
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
            ->assertSessionHas('success', 'Warning created successfully.');

        $warned = MinecraftPlayer::whereUuid(new MinecraftUUID($payload['warned_uuid']))->sole();
        $warner = MinecraftPlayer::whereUuid(new MinecraftUUID($payload['warner_uuid']))->sole();
        $warning = PlayerWarning::query()->sole();
        expect($warned->alias)->toBe('Rulebreaker')
            ->and($warner->alias)->toBe('Moderator')
            ->and($warning->warned_player_id)->toBe($warned->id)
            ->and($warning->warner_player_id)->toBe($warner->id)
            ->and($warning->reason)->toBe('Spamming chat')
            ->and($warning->additional_info)->toBe('Three times in an hour')
            ->and($warning->weight)->toBe(1)
            ->and((bool) $warning->is_acknowledged)->toBeFalse()
            ->and($warning->created_at->toDateTimeString())->toBe('2026-03-01 12:00:00');
    });
});

describe('edit and update', function () {
    it('refuses to update a warning without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);
        $warning = PlayerWarning::factory()->withPlayers()->create(['reason' => 'Original']);

        $this->actingAs($staff)->get(warningRoute('edit', $warning))->assertForbidden();
        $this->put(warningRoute('update', $warning), warningPayload())->assertForbidden();

        expect($warning->refresh()->reason)->toBe('Original');
    });

    it('updates a warning without changing its weight or acknowledgement', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);
        $warning = PlayerWarning::factory()->withPlayers()->acknowledged()->create(['weight' => 3]);
        $newWarned = MinecraftPlayer::factory()->create();

        $this->actingAs($manager)
            ->put(warningRoute('update', $warning), warningPayload([
                'warned_uuid' => $newWarned->uuid,
                'warned_alias' => $newWarned->alias,
                'reason' => 'Updated reason',
                'weight' => 9,
            ]))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
            ->assertSessionHas('success', 'Warning updated successfully.');

        $warning->refresh();
        expect($warning->warned_player_id)->toBe($newWarned->id)
            ->and($warning->reason)->toBe('Updated reason')
            ->and($warning->weight)->toBe(3)
            ->and((bool) $warning->is_acknowledged)->toBeTrue();
    });
});

describe('destroy', function () {
    it('refuses to delete a warning without the edit permission', function () {
        $staff = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_VIEW->value]);
        $warning = PlayerWarning::factory()->withPlayers()->create();

        $this->actingAs($staff)->delete(warningRoute('destroy', $warning))->assertForbidden();

        $this->assertModelExists($warning);
    });

    it('deletes a warning', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::WARNINGS_EDIT->value]);
        $warning = PlayerWarning::factory()->withPlayers()->create();

        $this->actingAs($manager)
            ->delete(warningRoute('destroy', $warning))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_WARNINGS_INDEX))
            ->assertSessionHas('success', 'Warning deleted successfully.');

        $this->assertModelMissing($warning);
    });
});

it('has no warning detail route', function () {
    expect(Route::has('manage.warnings.show'))->toBeFalse();
});
