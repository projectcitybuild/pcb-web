<?php

namespace App\Http\Middleware;

use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops staff from giving a deleted account an email address, a player or a role again.
 */
final class PreventChangesToDeletedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->route('account');

        abort_if(
            ! $request->isMethodSafe() && $account instanceof Account && $account->isDeleted(),
            403,
            'This account has been deleted',
        );

        return $next($request);
    }
}
