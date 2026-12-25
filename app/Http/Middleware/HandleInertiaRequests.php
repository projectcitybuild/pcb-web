<?php

namespace App\Http\Middleware;

use App\Domains\MinecraftPlayers\AccountAvatarUuid;
use App\Domains\ReviewQueue\PendingReviewCounts;
use App\Http\Data\Admin\AdminAccountSummaryData;
use App\Http\Data\Admin\AdminSharedPagePropsData;
use App\Models\Account;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     */
    public function rootView(Request $request)
    {
        // We define this inside Controllers instead due to supporting
        // multiple Inertia apps
        return parent::rootView($request);
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $versionProps = [
            'appVersion' => config('app.version'),
            'commitSha' => config('app.commit'),
            'environment' => config('sentry.environment') ?? config('app.env'),
        ];

        $isAdminArea = $request->is(patterns: [
            'manage*',
            'review*',
            'audit*',
            'analyze*',
        ]);
        if ($isAdminArea) {
            $sharedProps = [
                ...parent::share($request),
                ...$versionProps,
            ];

            $sharedProps['success'] = fn () => AdminSharedPagePropsData::serializeProp(
                'success',
                $request->session()->get('success'),
            );
            $pendingReviewCounts = app(PendingReviewCounts::class);
            $sharedProps['pending_appeals'] = fn () => AdminSharedPagePropsData::serializeProp(
                'pending_appeals',
                $pendingReviewCounts->banAppeals(),
            );
            $sharedProps['pending_build_rank_apps'] = fn () => AdminSharedPagePropsData::serializeProp(
                'pending_build_rank_apps',
                $pendingReviewCounts->builderRankApplications(),
            );
            $account = $request->user();
            $sharedProps['pending_player_reports'] = fn () => AdminSharedPagePropsData::serializeProp(
                'pending_player_reports',
                $pendingReviewCounts->playerReports(includeAdministratorOnly: (bool) $account?->isAdmin()),
            );
            $sharedProps['pending_security_alerts'] = fn () => AdminSharedPagePropsData::serializeProp(
                'pending_security_alerts',
                $pendingReviewCounts->securityAlerts(),
            );
            $sharedProps['pending_staff_apps'] = fn () => AdminSharedPagePropsData::serializeProp(
                'pending_staff_apps',
                $pendingReviewCounts->staffApplications(),
            );

            $sharedProps['signed_in_account'] = fn () => AdminSharedPagePropsData::serializeProp(
                'signed_in_account',
                $account instanceof Account
                    ? new AdminAccountSummaryData(
                        name: $account->username,
                        avatarUuid: app(AccountAvatarUuid::class)->forAccount($account),
                    )
                    : null,
            );

            return $sharedProps;
        }

        return $versionProps;
    }
}
