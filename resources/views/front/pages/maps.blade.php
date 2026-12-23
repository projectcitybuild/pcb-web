@extends('front.layouts.root-layout')

@section('title', 'Live Minecraft World Maps')
@section('meta_description', 'Explore live, interactive maps of Project City Build’s Minecraft worlds in your browser.')

@push('head')
    <style>
        html, body {
            height: 100%;
            min-height: 100%;
        }
        #app {
            width: 100%;
            height: 100%;
        }
    </style>
@endpush

@section('body')
    <div class="flex flex-col bg-black size-full">
        <x-front::navbar />

        <h1 class="sr-only">Live Minecraft world maps</h1>

        <iframe
            title="Live map of the Project City Build Minecraft worlds"
            class="size-full grow"
            src="https://maps.pcbmc.co"
            style="grow: 1; border: 0">
            Your browser does not support or has disabled iFrames
        </iframe>
    </div>
@endsection
