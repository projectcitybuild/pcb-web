<?php

namespace App\Http\Controllers\Front;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebReviewPermission;
use App\Domains\StaffApplications\Exceptions\StaffApplicationAlreadyInProgressException;
use App\Domains\StaffApplications\UseCases\CreateStaffApplication;
use App\Http\Controllers\WebController;
use App\Http\Requests\Front\StaffApplicationRequest;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\StaffApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class StaffApplicationController extends WebController
{
    use AuthorizesPermissions;

    public function show(Request $request, StaffApplication $application): View
    {
        abort_unless(
            $request->user()->id === $application->account_id || $this->can(WebReviewPermission::STAFF_APPS_VIEW),
            403,
        );

        return view('front.pages.staff-application.staff-application-status')
            ->with(compact('application'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        /** @var Account $account */
        $account = $request->user();

        $applicationInProgress = StaffApplication::pending()
            ->where('account_id', $account->id)
            ->latest()
            ->first();

        if ($applicationInProgress !== null) {
            return to_route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $applicationInProgress);
        }

        return view('front.pages.staff-application.staff-application-form', [
            'minecraftUsername' => $account->minecraftAccount()->first()?->alias,
            'discordUsername' => $account->discordAccount?->username,
        ]);
    }

    public function store(StaffApplicationRequest $request, CreateStaffApplication $createStaffApplication): RedirectResponse
    {
        try {
            $application = $createStaffApplication->execute($request->user(), $request->toSubmission());
        } catch (StaffApplicationAlreadyInProgressException) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'You cannot submit another application while you have another application under review']);
        }

        return to_route(RoutesWebFront::FRONT_STAFF_APPLY_STATUS, $application);
    }
}
