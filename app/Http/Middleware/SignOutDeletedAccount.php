<?php

namespace App\Http\Middleware;

use App\Domains\Login\UseCases\LogoutAccount;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the sessions that were still open on other devices when the account was deleted.
 */
final class SignOutDeletedAccount
{
    public function __construct(private readonly LogoutAccount $logoutAccount) {}

    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if ($account instanceof Account && $account->isDeleted()) {
            $this->logoutAccount->execute();

            return redirect()->route(RoutesWebFront::FRONT_LOGIN);
        }

        return $next($request);
    }
}
