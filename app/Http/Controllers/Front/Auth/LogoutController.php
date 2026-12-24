<?php

namespace App\Http\Controllers\Front\Auth;

use App\Domains\Login\UseCases\LogoutAccount;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Http\RedirectResponse;

final class LogoutController extends WebController
{
    public function __construct(
        private readonly LogoutAccount $logoutUseCase,
    ) {}

    public function __invoke(): RedirectResponse
    {
        $this->logoutUseCase->execute();

        return redirect()->route(RoutesWebFront::FRONT_LOGIN);
    }
}
