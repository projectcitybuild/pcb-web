<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Http\Controllers\WebController;
use Illuminate\Contracts\View\View;

class MfaStatusController extends WebController
{
    public function show(): View
    {
        return view('front.pages.account.settings.mfa');
    }
}
