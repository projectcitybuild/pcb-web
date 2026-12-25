@extends('front.layouts.root-layout')

@section('title', 'Player Ban List')
@section('meta_description', 'Search the players currently banned from the Project City Build Minecraft server, and find out how to appeal a ban.')

@section('body')
    <x-front::form-page
        background="resources/images/bg_courthouse.webp"
        title="Banned Players"
    >
        <x-slot:intro>
            If you believe you have been banned unfairly, please <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_APPEAL) }}" class="font-semibold text-form-accent-soft underline underline-offset-4 hover:text-white">submit an appeal</a>.
            Players looking for a second chance may also plead their case.
        </x-slot:intro>

        <x-front::form-panel title="Active bans">
            <div
                id="ban-list"
                class="mt-5"
                data-endpoint="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_BANLIST) }}"
                data-initial-query="{{ $query }}"
                data-initial-results="{{ $bans->toJson() }}"
            ></div>
        </x-front::form-panel>
    </x-front::form-page>
@endsection

@push('end')
    @vite('resources/js/front/bans/bans.ts')
@endpush
