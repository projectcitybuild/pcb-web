@extends('front.layouts.root-layout')

@php
    use App\Domains\StaffApplications\Data\PcbService;
    use App\Domains\StaffApplications\Data\StaffApplicationStatus;
@endphp

@section('title', 'Status - Staff Application')
@section('meta_description', 'Check the review status of your Project City Build staff application.')

@section('body')
    <x-front::form-page
        background="resources/images/bg_survival.webp"
        title="Staff Application"
        description="Track the review of your staff application."
    >
        <x-front::form-panel title="Application progress">
            <ol class="form-status-flow mt-5">
                <li class="form-status-flow__step form-status-flow__step--complete">01 · Submitted</li>
                <li class="form-status-flow__step form-status-flow__step--complete">02 · In Review</li>
                <li @class(['form-status-flow__step', 'form-status-flow__step--complete' => $application->isReviewed()])>03 · Decision</li>
            </ol>
        </x-front::form-panel>

        @php
            $submissionSections = [
                'Your accounts' => [
                    'Minecraft username' => $application->minecraft_alias,
                    'Discord username' => $application->discord_username,
                ],
                'About you' => [
                    'Real name' => $application->real_name,
                    'Age' => $application->age,
                    'Pronouns' => $application->pronouns,
                    'PCB services used regularly' => collect($application->services_used)
                        ->map(fn (string $service) => PcbService::tryFrom($service)?->humanReadable() ?? $service)
                        ->implode(', '),
                    'Country' => $application->country,
                    'Time zone' => $application->timezone,
                    'Previously banned from PCB services' => $application->has_been_banned ? 'Yes' : 'No',
                    'Why were you banned?' => $application->ban_explanation,
                ],
                'Application details' => [
                    'Recommended by' => $application->recommended_by,
                    'Team' => $application->team->humanReadable(),
                    'Why you applied and what you could contribute' => $application->motivation,
                    'Other information' => $application->additional_information,
                ],
                'Disclosure' => [
                    'Staff roles on other Minecraft servers' => $application->other_server_positions,
                ],
            ];
        @endphp

        <x-front::form-panel title="Your submission">
            @foreach ($submissionSections as $sectionTitle => $answers)
                <h3 class="mt-6 text-sm font-semibold uppercase tracking-wide text-gray-400 first-of-type:mt-4">{{ $sectionTitle }}</h3>
                <dl class="form-detail-list mt-3">
                    @foreach ($answers as $label => $answer)
                        @if (filled($answer))
                            <div class="form-detail-list__row">
                                <dt class="form-detail-list__label">{{ $label }}</dt>
                                <dd class="form-detail-list__value">{{ $answer }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            @endforeach
        </x-front::form-panel>

        <x-front::form-panel title="Review updates">
            <div class="mt-5 space-y-3">
                @if ($application->status === StaffApplicationStatus::APPROVED)
                    <div class="form-status-event border-emerald-300/30 bg-emerald-950/25">
                        <p class="font-semibold text-emerald-200">Application successful</p>
                        <p class="mt-2 text-sm text-gray-300">A member of staff will contact you on Discord about the next steps.</p>
                        <p class="form-status-event__meta">{{ $application->closed_at }}</p>
                    </div>
                @endif

                @if ($application->status === StaffApplicationStatus::DENIED)
                    <div class="form-status-event border-red-300/30 bg-red-950/25">
                        <p class="font-semibold text-red-200">Application unsuccessful</p>
                        <p class="mt-2 text-sm text-gray-300">The staff team provided the following feedback:</p>
                        <p class="mt-3 whitespace-pre-wrap rounded-lg border border-white/10 bg-black/10 p-4 text-sm italic text-gray-200">{{ $application->denied_reason }}</p>
                        <p class="form-status-event__meta">{{ $application->closed_at }}</p>
                    </div>
                @endif

                <div class="form-status-event">
                    <p class="font-semibold text-white">Application submitted for review</p>
                    <p class="mt-2 text-sm text-gray-300">If we need more information, a member of staff will contact you on Discord within 7 days.</p>
                    <p class="form-status-event__meta">{{ $application->created_at }}</p>
                </div>
            </div>
        </x-front::form-panel>
    </x-front::form-page>
@endsection
