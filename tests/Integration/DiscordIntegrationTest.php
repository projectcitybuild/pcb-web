<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\DiscordRoleMapping;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passport\Passport;
use Tests\Support\DiscordIntegrationPassport;
use Tests\Support\StaffAccountFactory;

uses(DiscordIntegrationPassport::class, StaffAccountFactory::class);

const DISCORD_ROLE_SYNC_GUILD_ID = '987654321098765432';
const DISCORD_ROLE_SYNC_URL = 'http://api.localhost/v3/discord/users/123456789012345678/roles';

beforeEach(function () {
    $this->setUpDiscordIntegrationPassport();
    config(['services.discord.guild_id' => DISCORD_ROLE_SYNC_GUILD_ID]);
});

describe('role sync API', function () {
    it('returns the managed and desired Discord roles for a linked Discord user', function () {
        $account = Account::factory()->create();
        $mappedRole = Role::factory()->create();
        $disabledRole = Role::factory()->create();
        $unmappedRole = Role::factory()->create();
        $notHeldRole = Role::factory()->create();
        $account->roles()->attach([$mappedRole->id, $disabledRole->id, $unmappedRole->id]);
        ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
        DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $mappedRole->id,
            'discord_role_id' => '234567890123456789',
        ]);
        DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $disabledRole->id,
            'discord_role_id' => '345678901234567890',
            'enabled' => false,
        ]);
        DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $notHeldRole->id,
            'discord_role_id' => '456789012345678901',
        ]);
        DiscordRoleMapping::factory()->create([
            'guild_id' => '876543210987654321',
            'role_id' => $mappedRole->id,
            'discord_role_id' => '567890123456789012',
        ]);
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $token = $this->issueDiscordIntegrationToken($client, 'discord.roles.sync');

        $this->withToken($token)
            ->getJson(DISCORD_ROLE_SYNC_URL)
            ->assertOk()
            ->assertExactJson([
                'discord_user_id' => '123456789012345678',
                'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
                'linked' => true,
                'managed_role_ids' => ['234567890123456789', '345678901234567890', '456789012345678901'],
                'desired_role_ids' => ['234567890123456789'],
            ]);
    });

    it('reports an unlinked Discord user as having no desired roles so the bot removes managed roles', function () {
        $account = Account::factory()->create();
        $role = Role::factory()->create();
        $account->roles()->attach($role->id);
        DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ]);
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $token = $this->issueDiscordIntegrationToken($client, 'discord.roles.sync');

        $this->withToken($token)
            ->getJson(DISCORD_ROLE_SYNC_URL)
            ->assertOk()
            ->assertExactJson([
                'discord_user_id' => '123456789012345678',
                'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
                'linked' => false,
                'managed_role_ids' => ['234567890123456789'],
                'desired_role_ids' => [],
            ]);
    });

    it('returns 503 when the Discord guild is not configured', function () {
        config(['services.discord.guild_id' => null]);
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $token = $this->issueDiscordIntegrationToken($client, 'discord.roles.sync');

        $this->withToken($token)
            ->getJson(DISCORD_ROLE_SYNC_URL)
            ->assertServiceUnavailable();
    });

    it('returns 401 without a token or with an invalid token', function () {
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);

        $this->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
        $this->withToken('invalid-token')->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
    });

    it('returns 401 for a token issued to a user rather than the integration client', function () {
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $account = Account::factory()->create(['id' => $client->getKey()]);
        Passport::actingAs($account, ['discord.roles.sync'], 'api', $client);

        $this->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
    });

    it('returns 403 for an integration token without the role sync scope', function () {
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $token = $this->issueDiscordIntegrationToken($client, 'openid');

        $this->withToken($token)->getJson(DISCORD_ROLE_SYNC_URL)->assertForbidden();
    });

    it('returns 401 for a token issued to another client', function () {
        $integrationClient = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        $otherClient = $this->createDiscordIntegrationClient('Another Integration');
        config(['services.discord.passport_client_id' => (string) $integrationClient->getKey()]);
        $token = $this->issueDiscordIntegrationToken($otherClient, 'discord.roles.sync');

        $this->withToken($token)->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
    });

    it('returns 401 for an expired token', function () {
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        Passport::clientCredentialsTokensExpireIn(now()->subMinute());
        $token = $this->issueDiscordIntegrationToken($client, 'discord.roles.sync');

        $this->withToken($token)->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
    });

    it('returns 401 for a revoked token', function () {
        $client = $this->createDiscordIntegrationClient('CityBuild Discord Integration');
        config(['services.discord.passport_client_id' => (string) $client->getKey()]);
        $token = $this->issueDiscordIntegrationToken($client, 'discord.roles.sync');
        Passport::token()->newQuery()->where('client_id', $client->getKey())->firstOrFail()->revoke();

        $this->withToken($token)->getJson(DISCORD_ROLE_SYNC_URL)->assertUnauthorized();
    });
});

describe('managing role mappings', function () {
    it('lists only the configured guild\'s mappings', function () {
        config(['inertia.ssr.enabled' => false]);
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
        $role = Role::factory()->create(['name' => 'Builder']);
        $mapping = DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ]);
        DiscordRoleMapping::factory()->create(['guild_id' => '876543210987654321']);

        $this->actingAs($manager)
            ->get(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Discord/DiscordRoleMappingList')
                ->where('guild_id', DISCORD_ROLE_SYNC_GUILD_ID)
                ->where('guild_configured', true)
                ->where('mappings', [[
                    'id' => $mapping->id,
                    'role_id' => $role->id,
                    'role_name' => 'Builder',
                    'discord_role_id' => '234567890123456789',
                    'enabled' => true,
                ]])
            );
    });

    it('lists no mappings and refuses new ones when the guild is not configured', function () {
        config([
            'inertia.ssr.enabled' => false,
            'services.discord.guild_id' => 'not-a-snowflake',
        ]);
        $manager = $this->createStaffAccountWithPermissions([
            WebManagePermission::ROLES_VIEW->value,
            WebManagePermission::ROLES_EDIT->value,
        ]);
        $role = Role::factory()->create();
        DiscordRoleMapping::factory()->create(['guild_id' => 'not-a-snowflake']);

        $this->actingAs($manager)
            ->get(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guild_id', null)
                ->where('guild_configured', false)
                ->where('mappings', [])
            );
        $this->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ])->assertServiceUnavailable();

        $this->assertDatabaseCount(DiscordRoleMapping::class, 1);
    });

    it('creates an enabled mapping for the configured guild, audits it and resyncs every linked account', function () {
        config(['audit.console' => true]);
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $externalAccount = ExternalAccount::factory()->create(['provider_user_id' => '123456789012345678']);
        $role = Role::factory()->create();
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
                'role_id' => $role->id,
                'discord_role_id' => '234567890123456789',
            ])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
            ->assertSessionHas('success', 'Discord role mapping created successfully.');

        $mapping = DiscordRoleMapping::query()->sole();
        expect($mapping->only(['guild_id', 'role_id', 'discord_role_id', 'enabled']))->toBe([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
            'enabled' => true,
        ]);
        expect($mapping->audits()->where('event', 'created')->sole()->new_values)->toMatchArray([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
            'enabled' => true,
        ]);
        Queue::assertPushedOn(
            JobQueue::BULK->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $externalAccount->provider_user_id,
        );
    });

    it('rejects a mapping for an already mapped role or with an invalid Discord role id', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $role = Role::factory()->create();
        DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
        ]);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->post(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE), [
                'role_id' => $role->id,
                'discord_role_id' => 'not-a-snowflake',
            ])
            ->assertSessionHasErrors([
                'role_id' => 'The role id has already been taken.',
                'discord_role_id' => 'The discord role id format is invalid.',
            ]);

        $this->assertDatabaseCount(DiscordRoleMapping::class, 1);
        Queue::assertNothingPushed();
    });

    it('disables a mapping, audits it and resyncs every linked account', function () {
        config(['audit.console' => true]);
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $externalAccount = ExternalAccount::factory()->create(['provider_user_id' => '123456789012345678']);
        $mapping = DiscordRoleMapping::factory()->create(['guild_id' => DISCORD_ROLE_SYNC_GUILD_ID]);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), ['enabled' => false])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
            ->assertSessionHas('success', 'Discord role mapping updated successfully.');

        expect($mapping->fresh()->enabled)->toBeFalse();
        $audit = $mapping->audits()->where('event', 'updated')->sole();
        expect((bool) $audit->old_values['enabled'])->toBeTrue();
        expect((bool) $audit->new_values['enabled'])->toBeFalse();
        Queue::assertPushedOn(
            JobQueue::BULK->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $externalAccount->provider_user_id,
        );
    });

    it('does not resync when a mapping update changes nothing', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        ExternalAccount::factory()->create();
        $mapping = DiscordRoleMapping::factory()->create(['guild_id' => DISCORD_ROLE_SYNC_GUILD_ID]);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->put(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE, $mapping), ['enabled' => true])
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX));

        expect($mapping->fresh()->enabled)->toBeTrue();
        Queue::assertNothingPushed();
    });

    it('keeps mapped website roles from being deleted', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $role = Role::factory()->create();
        DiscordRoleMapping::factory()->create([
            'role_id' => $role->id,
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
        ]);

        $this->actingAs($manager)
            ->delete('/manage/roles/'.$role->id)
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_ROLES_INDEX))
            ->assertSessionHasErrors('role');

        $this->assertModelExists($role);
    });

    it('deletes a mapping, audits it and resyncs every linked account', function () {
        config(['audit.console' => true]);
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $externalAccount = ExternalAccount::factory()->create(['provider_user_id' => '123456789012345678']);
        $role = Role::factory()->create();
        $mapping = DiscordRoleMapping::factory()->create([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ]);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_DESTROY, $mapping))
            ->assertRedirect(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX))
            ->assertSessionHas('success', 'Discord role mapping deleted successfully.');

        $this->assertModelMissing($mapping);
        expect($mapping->audits()->where('event', 'deleted')->sole()->old_values)->toMatchArray([
            'guild_id' => DISCORD_ROLE_SYNC_GUILD_ID,
            'role_id' => $role->id,
            'discord_role_id' => '234567890123456789',
        ]);
        Queue::assertPushedOn(
            JobQueue::BULK->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $externalAccount->provider_user_id,
        );
    });

    it('forbids deleting a mapping without edit permission', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_VIEW->value]);
        $mapping = DiscordRoleMapping::factory()->create(['guild_id' => DISCORD_ROLE_SYNC_GUILD_ID]);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_DESTROY, $mapping))
            ->assertForbidden();

        $this->assertModelExists($mapping);
        Queue::assertNothingPushed();
    });

    it('returns 404 when deleting a mapping from another guild', function () {
        $manager = $this->createStaffAccountWithPermissions([WebManagePermission::ROLES_EDIT->value]);
        $mapping = DiscordRoleMapping::factory()->create(['guild_id' => '876543210987654321']);
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->actingAs($manager)
            ->delete(route(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_DESTROY, $mapping))
            ->assertNotFound();

        $this->assertModelExists($mapping);
        Queue::assertNothingPushed();
    });
});
