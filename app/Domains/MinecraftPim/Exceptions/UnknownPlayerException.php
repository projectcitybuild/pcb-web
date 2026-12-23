<?php

namespace App\Domains\MinecraftPim\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class UnknownPlayerException extends Exception implements ShouldntReport
{
    public function render(Request $request): Response
    {
        return response()->json(
            [
                'id' => 'unknown_player',
                'message' => $this->getMessage() ?: 'No player has this UUID',
            ],
            Response::HTTP_NOT_FOUND,
        );
    }
}
