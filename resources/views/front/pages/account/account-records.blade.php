@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')
@use('App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus')
@use('App\Domains\MinecraftBanAppeals\Data\BanAppealStatus')

@section('title', 'Records')
@section('meta_description', 'Review records associated with your Project City Build account.')

@section('content')
    <section aria-labelledby="builder-applications-heading">
        <x-front::account-page-header
            heading-id="builder-applications-heading"
            eyebrow="Build rank"
            title="Builder rank applications"
        >
            <x-slot:actions>
                <a href="{{ route(RoutesWebFront::FRONT_RANK_UP) }}" class="form-button form-button--small">
                    New application
                    <x-front::account-icon name="arrow-right" class="size-4" />
                </a>
            </x-slot:actions>
        </x-front::account-page-header>

        @if ($builderRankApplications->isEmpty())
            <x-front::empty-state
                title="No applications yet"
                description="Your builder rank applications will be listed here."
                class="mt-0!"
            />
        @else
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th scope="col" class="data-table__cell py-3">Submitted</th>
                            <th scope="col" class="data-table__cell py-3">Status</th>
                            <th scope="col" class="data-table__cell py-3">Minecraft alias</th>
                            <th scope="col" class="data-table__cell py-3">Build location</th>
                            <th scope="col" class="data-table__cell py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($builderRankApplications as $application)
                        <tr class="data-table__row">
                            <td class="data-table__cell data-table__muted whitespace-nowrap">
                                @if ($application->created_at)
                                    <time datetime="{{ $application->created_at->toIso8601String() }}" title="{{ $application->created_at->format('j M Y, g:i A T') }}">{{ $application->created_at->format('j M Y') }}</time>
                                @else
                                    Unknown
                                @endif
                            </td>
                            <td class="data-table__cell">
                                @php
                                    $statusTone = match ($application->status) {
                                        ApplicationStatus::APPROVED => 'success',
                                        ApplicationStatus::DENIED => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <x-front::account-badge :tone="$statusTone">{{ $application->status->humanReadable() }}</x-front::account-badge>
                            </td>
                            <td class="data-table__cell whitespace-nowrap text-gray-200">{{ $application->minecraft_alias }}</td>
                            <td class="data-table__cell data-table__muted max-w-xs truncate" title="{{ $application->build_location }}">{{ $application->build_location }}</td>
                            <td class="data-table__cell text-right">
                                <a href="{{ route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application) }}" class="whitespace-nowrap font-medium text-amber-300 hover:text-amber-200">
                                    View<span class="sr-only"> application from {{ $application->created_at?->format('j M Y') }}</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="ban-appeals-heading" class="mt-10">
        <x-front::account-page-header
            heading-id="ban-appeals-heading"
            eyebrow="Account support"
            title="Ban appeals"
        >
            <x-slot:actions>
                <a href="{{ route(RoutesWebFront::FRONT_APPEAL) }}" class="form-button form-button--secondary form-button--small">
                    New appeal
                    <x-front::account-icon name="arrow-right" class="size-4" />
                </a>
            </x-slot:actions>
        </x-front::account-page-header>

        @if ($banAppeals->isEmpty())
            <x-front::empty-state
                title="No appeals yet"
                description="Any ban appeals you submit will appear here."
                class="mt-0!"
            />
        @else
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th scope="col" class="data-table__cell py-3">Submitted</th>
                            <th scope="col" class="data-table__cell py-3">Status</th>
                            <th scope="col" class="data-table__cell py-3">Minecraft UUID</th>
                            <th scope="col" class="data-table__cell py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($banAppeals as $banAppeal)
                        <tr class="data-table__row">
                            <td class="data-table__cell data-table__muted whitespace-nowrap">
                                @if ($banAppeal->created_at)
                                    <time datetime="{{ $banAppeal->created_at->toIso8601String() }}" title="{{ $banAppeal->created_at->format('j M Y, g:i A T') }}">{{ $banAppeal->created_at->format('j M Y') }}</time>
                                @else
                                    Unknown
                                @endif
                            </td>
                            <td class="data-table__cell">
                                @php
                                    $statusTone = match ($banAppeal->status) {
                                        BanAppealStatus::ACCEPTED_UNBAN, BanAppealStatus::ACCEPTED_TEMPBAN => 'success',
                                        BanAppealStatus::DENIED => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <x-front::account-badge :tone="$statusTone">{{ $banAppeal->status->humanReadable() }}</x-front::account-badge>
                            </td>
                            <td class="data-table__cell whitespace-nowrap font-mono text-xs text-gray-400">{{ $banAppeal->minecraft_uuid }}</td>
                            <td class="data-table__cell text-right">
                                <a href="{{ route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal) }}" class="whitespace-nowrap font-medium text-amber-300 hover:text-amber-200">
                                    View<span class="sr-only"> appeal from {{ $banAppeal->created_at?->format('j M Y') }}</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
