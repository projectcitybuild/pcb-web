<?php

use App\Http\Controllers\Admin\Manage\DiscordRoleMappingController;
use App\Http\Controllers\Admin\Manage\PassportClients\PassportClientController;
use App\Http\Controllers\Admin\Manage\Permissions\PermissionsController;
use App\Http\Controllers\Admin\Manage\Roles\RoleAccountController;
use App\Http\Controllers\Admin\Manage\Roles\RoleController;
use App\Http\Controllers\Admin\Manage\Roles\RolePermissionController;
use App\Http\Routes\RoutesWebAdmin;
use Illuminate\Support\Facades\Route;

Route::get('roles', [RoleController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_INDEX);
Route::get('roles/create', [RoleController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_CREATE);
Route::post('roles', [RoleController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_STORE);
Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_EDIT);
Route::put('roles/{role}', [RoleController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_UPDATE);
Route::delete('roles/{role}', [RoleController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_DESTROY);
Route::get('roles/{role}/accounts', [RoleAccountController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_ACCOUNTS_INDEX);
Route::get('roles/{role}/permissions', [RolePermissionController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_INDEX);
Route::put('roles/{role}/permissions', [RolePermissionController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_ROLES_PERMISSIONS_UPDATE);

Route::get('permissions', [PermissionsController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PERMISSIONS_INDEX);

Route::get('discord/role-mappings', [DiscordRoleMappingController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_INDEX);
Route::post('discord/role-mappings', [DiscordRoleMappingController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_STORE);
Route::put('discord/role-mappings/{discordRoleMapping}', [DiscordRoleMappingController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_UPDATE);
Route::delete('discord/role-mappings/{discordRoleMapping}', [DiscordRoleMappingController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_DISCORD_ROLE_MAPPINGS_DESTROY);

Route::get('passport-clients', [PassportClientController::class, 'index'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_INDEX);
Route::get('passport-clients/create', [PassportClientController::class, 'create'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_CREATE);
Route::post('passport-clients', [PassportClientController::class, 'store'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_STORE);
Route::get('passport-clients/{passport_client}/edit', [PassportClientController::class, 'edit'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_EDIT);
Route::match(['PUT', 'PATCH'], 'passport-clients/{passport_client}', [PassportClientController::class, 'update'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_UPDATE);
Route::delete('passport-clients/{passport_client}', [PassportClientController::class, 'destroy'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_DESTROY);
Route::post('passport-clients/{passport_client}/regenerate-secret', [PassportClientController::class, 'regenerateSecret'])
    ->name(RoutesWebAdmin::MANAGE_PASSPORT_CLIENTS_REGENERATE_SECRET);
