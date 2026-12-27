<?php

namespace App\Http\Controllers\Front\BanAppeal;

use App\Domains\Captcha\Rules\CaptchaRule;
use App\Domains\HoneyPot\Rules\HoneyPotRule;
use App\Domains\MinecraftBanAppeals\BanAppealSignedUrl;
use App\Domains\MinecraftBanAppeals\UseCases\CreateBanAppeal;
use App\Http\Controllers\WebController;
use App\Models\GamePlayerBan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BanAppealFormController extends WebController
{
    public function index(Request $request): View
    {
        return view('front.pages.ban-appeal.form', ['ban' => null]);
    }

    public function show(Request $request, GamePlayerBan $ban): View
    {
        return view('front.pages.ban-appeal.form', compact('ban'));
    }

    public function store(
        Request $request,
        CaptchaRule $captchaRule,
        HoneyPotRule $honeyPotRule,
        CreateBanAppeal $createBanAppeal,
    ): RedirectResponse {
        $validated = collect($request->validate([
            'captcha-response' => ['required', $captchaRule],
            'minecraft_uuid' => 'required',
            'date_of_ban' => 'required',
            'ban_id' => ['nullable', 'integer'],
            'email' => ['required', 'email'],
            'ban_reason' => 'required',
            'unban_reason' => 'required',
            'details' => $honeyPotRule,
        ]));
        $banAppeal = $createBanAppeal->execute(
            banId: $validated->get('ban_id'),
            email: $validated->get('email'),
            minecraftUuid: $validated->get('minecraft_uuid'),
            dateOfBan: $validated->get('date_of_ban'),
            banReason: $validated->get('ban_reason'),
            unbanReason: $validated->get('unban_reason'),
            account: $request->user(),
        );
        return redirect(BanAppealSignedUrl::for($banAppeal));
    }
}
