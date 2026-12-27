<?php

namespace App\Http\Controllers\Api\v3\Server;

use App\Domains\MinecraftPim\Services\OpAuditService;
use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MinecraftOpAuditController extends ApiController
{
    public function __construct(
        private readonly OpAuditService $opAuditService,
    ) {}

    public function store(Request $request): Response
    {
        // The column holds 191 characters and the service may prefix the command with "/".
        $validated = collect($request->validate([
            'command' => ['required', 'string', 'max:190'],
            'actor' => ['required', 'in:console,command_block,rcon,unknown'],
            'ip' => ['required', 'ip'],
            'meta' => ['json'],
        ]));

        return $this->opAuditService->logOpCommand(
            command: $validated->get('command'),
            actor: $validated->get('actor'),
            ip: $validated->get('ip'),
            meta: $validated->get('meta'),
        );
    }
}
