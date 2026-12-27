<?php

namespace App\Http\Controllers\Front\BanAppeal;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Controllers\WebController;
use App\Models\BanAppeal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BanAppealController extends WebController
{
    use AuthorizesPermissions;

    public function show(BanAppeal $banAppeal, Request $request): View
    {
        if (! $this->canView($banAppeal, $request)) {
            abort(403);
        }

        return view('front.pages.ban-appeal.show', compact('banAppeal'));
    }

    /**
     * An appeal is visible through its signed magic link, to the account that submitted it, or to reviewers.
     * Guest appeals have no owning account, so they are only reachable through the signed link.
     */
    private function canView(BanAppeal $banAppeal, Request $request): bool
    {
        if ($request->hasValidSignature()) {
            return true;
        }

        $user = $request->user();
        if ($user !== null && $banAppeal->account_id !== null && $user->getKey() === $banAppeal->account_id) {
            return true;
        }

        return $this->can(WebReviewPermission::BAN_APPEALS_VIEW);
    }
}
