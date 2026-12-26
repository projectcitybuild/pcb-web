@extends('front.layouts.root-layout')

@php
    use App\Domains\StaffApplications\Data\PcbService;
    use App\Domains\StaffApplications\Data\StaffApplicationFormOptions;
    use App\Domains\StaffApplications\Data\StaffTeam;
    use App\Http\Requests\Front\StaffApplicationRequest;
@endphp

@section('title', 'Staff Application')
@section('meta_description', 'Apply to join the Project City Build staff team.')

@section('body')
    <x-front::form-page
        background="resources/images/bg_survival.webp"
        title="Staff Application"
        description="Please complete all fields carefully. The more detail you provide about your experience, skills, and motivations, the easier it will be for us to fairly evaluate your application."
    >
        <x-front::form-panel title="We take staff applications seriously" variant="warning">
            <p class="mt-2 leading-7 text-amber-50/85">
                Joining the Project City Build staff team is a responsibility, not just a title. Staff members are trusted to uphold community standards, support players, and contribute positively to the server. Please ensure your application is truthful, respectful, and submitted in good faith. Applications found to contain false or misleading information may be rejected.
            </p>
        </x-front::form-panel>

        <x-front::form-panel title="Understanding the staff application process" title-class="form-panel__title--large">
            <ol class="mt-5 text-gray-200">
                @foreach ([
                    ['01', 'Application', 'Fill out this form to the best of your ability. Include your Discord username, as we will use this to contact you in relation to your application.'],
                    ['02', 'Review', 'Your application will be reviewed by the staff team. If we require additional information, a staff member will contact you within 7 days. This may involve clarifying details about your experience, availability, or motivations. Please be patient during this stage.'],
                    ['03', 'Decision', 'Once the review is complete, you will be notified of the outcome. Successful applicants may be invited to an interview or trial period before being confirmed as staff.'],
                ] as [$number, $title, $description])
                    <li class="grid grid-cols-[3.5rem_1fr] gap-4 border-b border-white/10 py-5 first:pt-0 last:border-b-0 last:pb-0 sm:grid-cols-[4.5rem_1fr] sm:gap-6">
                        <span aria-hidden="true" class="text-4xl font-black leading-none tracking-tight text-form-accent sm:text-5xl">{{ $number }}</span>
                        <p class="leading-7">
                            <strong class="block text-lg text-white">{{ $title }}</strong>
                            {{ $description }}
                        </p>
                    </li>
                @endforeach
            </ol>
        </x-front::form-panel>

        <x-front::form-panel title="More information">
            <p class="mt-2 text-gray-200">
                If you need more information about the staff application process, please reach out to a member of staff you feel comfortable discussing it with, or ask on Discord in the
                <a class="font-semibold text-form-accent-soft underline decoration-form-accent/50 underline-offset-4 hover:text-white" href="https://discord.com/invite/947PeWrAyH" target="_blank" rel="noopener noreferrer">#support</a>
                channel.
            </p>
        </x-front::form-panel>

        <x-front::form-shell
            method="post"
            action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_STAFF_APPLY_SUBMIT) }}"
            data-staff-application-form
            data-has-errors="{{ $errors->any() ? '1' : '0' }}"
        >
            @csrf

            @error('error')
                <x-validation-error>{{ $message }}</x-validation-error>
            @enderror

            <x-front::form-progress :total="4" />

            <x-front::form-section
                heading-id="staff-application-step-accounts"
                title="1. Your accounts"
                description="We will use your Discord account to contact you about this application."
                data-form-step
            >
                <div class="mt-5 grid gap-5">
                    <x-front::form-field
                        for="minecraft_username"
                        label="Your Minecraft username"
                        hint="If you have changed your username since registering, please include your original username as well."
                    >
                        <x-front::form-input
                            id="minecraft_username"
                            name="minecraft_username"
                            maxlength="191"
                            required
                            :value="old('minecraft_username', $minecraftUsername ?? '')"
                        />
                    </x-front::form-field>

                    <x-front::form-field
                        for="discord_username"
                        label="Your Discord username"
                        hint="Please ensure this is correct, as we will use this account to communicate with you about this application."
                    >
                        <x-front::form-input
                            id="discord_username"
                            name="discord_username"
                            maxlength="191"
                            required
                            :value="old('discord_username', $discordUsername ?? '')"
                        />
                    </x-front::form-field>
                </div>
            </x-front::form-section>

            <x-front::form-section
                heading-id="staff-application-step-about"
                title="2. Tell us about yourself"
                description="This helps us understand who you are and when you are available."
                data-form-step
            >
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-front::form-field for="real_name" label="What is your real name?">
                        <x-front::form-input
                            id="real_name"
                            name="real_name"
                            maxlength="191"
                            required
                            placeholder="First & last name"
                            autocomplete="name"
                            :value="old('real_name')"
                        />
                    </x-front::form-field>

                    <x-front::form-field for="age" label="How old are you?">
                        <x-front::form-input
                            id="age"
                            name="age"
                            type="number"
                            min="1"
                            max="120"
                            required
                            placeholder="e.g. 18"
                            :value="old('age')"
                        />
                    </x-front::form-field>
                </div>

                <fieldset class="mt-5 space-y-3">
                    <legend class="font-semibold">What are your preferred pronouns?</legend>
                    @foreach (StaffApplicationFormOptions::PRONOUNS as $pronouns)
                        <x-front::form-choice
                            name="pronouns"
                            :value="$pronouns"
                            :title="$pronouns"
                            :checked="old('pronouns') === $pronouns"
                            required
                        />
                    @endforeach
                    <x-front::form-choice
                        name="pronouns"
                        :value="StaffApplicationRequest::PRONOUNS_OTHER"
                        title="Other"
                        :checked="old('pronouns') === StaffApplicationRequest::PRONOUNS_OTHER"
                        required
                    />
                    <div data-show-when="pronouns={{ StaffApplicationRequest::PRONOUNS_OTHER }}">
                        <x-front::form-field for="pronouns_other" label="Your pronouns">
                            <x-front::form-input
                                id="pronouns_other"
                                name="pronouns_other"
                                maxlength="100"
                                required
                                :value="old('pronouns_other')"
                            />
                        </x-front::form-field>
                    </div>
                    @error('pronouns') <span class="form-field__error">{{ $message }}</span> @enderror
                </fieldset>

                <fieldset class="mt-5 space-y-3" data-required-group="Please select at least one service.">
                    <legend class="font-semibold">Which of the following PCB services do you use regularly?</legend>
                    <p class="form-field__hint">Select all that apply.</p>
                    @foreach (PcbService::cases() as $service)
                        <x-front::form-choice
                            type="checkbox"
                            name="services_used[]"
                            :value="$service->value"
                            :title="$service->humanReadable()"
                            :checked="in_array($service->value, old('services_used', []), true)"
                        />
                    @endforeach
                    @error('services_used') <span class="form-field__error">{{ $message }}</span> @enderror
                    @error('services_used.*') <span class="form-field__error">{{ $message }}</span> @enderror
                </fieldset>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-front::form-field for="country" label="Which country are you from?">
                        <select
                            id="country"
                            name="country"
                            class="form-control"
                            required
                            @if ($errors->has('country')) aria-invalid="true" aria-describedby="country-error" @endif
                        >
                            <option value="" disabled @selected(old('country') === null)>Select a country</option>
                            @foreach (StaffApplicationFormOptions::COUNTRIES as $country)
                                <option value="{{ $country }}" @selected(old('country') === $country)>{{ $country }}</option>
                            @endforeach
                        </select>
                    </x-front::form-field>

                    <x-front::form-field for="timezone" label="What is your time zone?">
                        <select
                            id="timezone"
                            name="timezone"
                            class="form-control"
                            required
                            @if ($errors->has('timezone')) aria-invalid="true" aria-describedby="timezone-error" @endif
                        >
                            <option value="" disabled @selected(old('timezone') === null)>Select a time zone</option>
                            @foreach (StaffApplicationFormOptions::TIMEZONES as $timezone)
                                <option value="{{ $timezone }}" @selected(old('timezone') === $timezone)>{{ $timezone }}</option>
                            @endforeach
                        </select>
                    </x-front::form-field>
                </div>

                <fieldset class="mt-5 space-y-3">
                    <legend class="font-semibold">Have you ever been banned from any Project City Build services?</legend>
                    <x-front::form-choice
                        name="has_been_banned"
                        value="1"
                        title="Yes"
                        :checked="old('has_been_banned') === '1'"
                        required
                    />
                    <x-front::form-choice
                        name="has_been_banned"
                        value="0"
                        title="No"
                        :checked="old('has_been_banned') === '0'"
                        required
                    />
                    @error('has_been_banned') <span class="form-field__error">{{ $message }}</span> @enderror
                </fieldset>

                <div class="mt-5" data-show-when="has_been_banned=1">
                    <x-front::form-field for="ban_explanation" label="Why were you banned?">
                        <x-front::form-textarea
                            id="ban_explanation"
                            name="ban_explanation"
                            rows="5"
                            maxlength="5000"
                            required
                            placeholder="Please include the reason you were banned, why you were unbanned, and any other players involved in the incident/s."
                        >{{ old('ban_explanation') }}</x-front::form-textarea>
                    </x-front::form-field>
                </div>
            </x-front::form-section>

            <x-front::form-section
                heading-id="staff-application-step-details"
                title="3. Application details"
                description="Tell us which team you would like to join and why."
                data-form-step
            >
                <div class="mt-5 grid gap-5">
                    <x-front::form-field for="recommended_by" label="Which staff member(s) recommended you?">
                        <x-front::form-input
                            id="recommended_by"
                            name="recommended_by"
                            maxlength="191"
                            required
                            :value="old('recommended_by')"
                        />
                    </x-front::form-field>

                    <fieldset class="space-y-3">
                        <legend class="font-semibold">Which team would you like to apply for?</legend>
                        @foreach (StaffTeam::cases() as $team)
                            <x-front::form-choice
                                name="team"
                                :value="$team->value"
                                :title="$team->humanReadable()"
                                :description="$team->description()"
                                :checked="old('team') === $team->value"
                                required
                            />
                        @endforeach
                        @error('team') <span class="form-field__error">{{ $message }}</span> @enderror
                    </fieldset>

                    <x-front::form-field
                        for="motivation"
                        label="Why would you like to apply for this position and what do you think you could contribute to the community?"
                    >
                        <x-front::form-textarea
                            id="motivation"
                            name="motivation"
                            rows="8"
                            maxlength="5000"
                            required
                            placeholder="Please be as detailed as you can, include any relevant experience you have that might be valuable to the team"
                        >{{ old('motivation') }}</x-front::form-textarea>
                    </x-front::form-field>

                    <x-front::form-field for="additional_information" label="Do you have any other information to share with us?">
                        <x-front::form-textarea
                            id="additional_information"
                            name="additional_information"
                            rows="5"
                            maxlength="5000"
                            required
                        >{{ old('additional_information') }}</x-front::form-textarea>
                    </x-front::form-field>
                </div>
            </x-front::form-section>

            <x-front::form-section
                heading-id="staff-application-step-disclosure"
                title="4. Disclosure and agreement"
                description="Check your answers before submitting your application."
                data-form-step
            >
                <div class="mt-5 space-y-5">
                    <x-front::form-field
                        for="other_server_positions"
                        label="Are you a member of staff, or do you hold a similar role on any other Minecraft servers?"
                    >
                        <x-front::form-textarea
                            id="other_server_positions"
                            name="other_server_positions"
                            rows="5"
                            maxlength="5000"
                            required
                            placeholder="You must disclose if you hold such a position. If you do, please provide details about the server and the position you hold."
                        >{{ old('other_server_positions') }}</x-front::form-textarea>
                    </x-front::form-field>

                    <div class="space-y-3">
                        <h3 class="font-semibold">Agreement</h3>
                        <p class="text-gray-300">
                            If accepted as a member of staff, I agree to abide by the
                            <a class="font-semibold text-form-accent-soft underline decoration-form-accent/50 underline-offset-4 hover:text-white" href="{{ route(\App\Http\Routes\RoutesWebRedirects::RULES) }}" target="_blank" rel="noopener noreferrer">Project City Build server rules</a>,
                            and the Project City Build Staff Code of Conduct.
                        </p>
                        <p class="text-gray-300">
                            I understand that I will be given the opportunity to review the staff code of conduct before my appointment is finalised.
                        </p>
                        <x-front::form-choice
                            type="checkbox"
                            name="agreement"
                            value="1"
                            title="I agree"
                            :checked="old('agreement') === '1'"
                            required
                        />
                        @error('agreement') <span class="form-field__error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </x-front::form-section>

            <x-front::form-actions>
                <x-front::form-button
                    type="button"
                    variant="secondary"
                    data-form-previous
                >Back</x-front::form-button>
                <x-front::form-button
                    type="button"
                    data-form-next
                >Continue</x-front::form-button>
                <x-front::form-button
                    type="submit"
                    data-form-submit
                >Submit application</x-front::form-button>
            </x-front::form-actions>
        </x-front::form-shell>
    </x-front::form-page>
@endsection
