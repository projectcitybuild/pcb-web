<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\AccountDeletion\Rules\NotAwaitingDeletion;
use App\Domains\MinecraftRegistration\Data\MinecraftRegistrationExpiredException;
use App\Domains\MinecraftRegistration\UseCases\SendMinecraftRegisterCodeEmail;
use App\Domains\MinecraftRegistration\UseCases\VerifyMinecraftRegistration;
use App\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class MinecraftRegisterController extends ApiController
{
    public function store(
        Request $request,
        SendMinecraftRegisterCodeEmail $createMinecraftRegistration,
    ): JsonResponse {
        $validated = collect($request->validate([
            'email' => ['required', 'email', 'ascii', new NotAwaitingDeletion],
            'alias' => ['required', 'string'],
            'uuid' => ['required', new MinecraftUUIDRule],
        ]));

        $createMinecraftRegistration->execute(
            minecraftUuid: new MinecraftUUID($validated->get('uuid')),
            minecraftAlias: $request->request->get('alias'),
            email: $request->request->get('email'),
        );

        return response()->json([]);
    }

    public function update(
        Request $request,
        VerifyMinecraftRegistration $verifyMinecraftRegistration,
    ): JsonResponse {
        $validated = collect($request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'code' => ['required'],
        ]));

        try {
            $verifyMinecraftRegistration->execute(
                code: $request->request->get('code'),
                minecraftUuid: new MinecraftUUID($validated->get('uuid')),
            );
        } catch (MinecraftRegistrationExpiredException $e) {
            // The request and registration carry the email address and registration code, so only identifiers are logged.
            Log::info('Attempted to complete registration for Minecraft UUID, but registration already expired', [
                'registration_id' => $e->registration->getKey(),
                'minecraft_uuid' => $e->registration->minecraft_uuid->trimmed(),
                'expired_at' => $e->registration->expires_at->toIso8601String(),
            ]);
            abort(410);
        }

        return response()->json([]);
    }
}
