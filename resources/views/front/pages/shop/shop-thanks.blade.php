@extends('front.layouts.root-layout')

@section('title', 'Thank You for Your Purchase')
@section('meta_description', 'Thank you for your purchase from Project City Build.')

@push('meta')
    <meta name="robots" content="noindex">
@endpush

@section('body')
    <x-front::navbar />

    <section class="bg-white py-20 text-gray-900">
        <div class="max-w-screen-2xl mx-auto px-6">
            <h1 class="text-5xl tracking-tight font-bold">Thank You!</h1>

            <p class="mt-3 text-lg">
                Your payment is being processed by Stripe.
            </p>
            <p class="mt-1 text-gray-500 text-sm">
                Please note that this can take time depending on payment method and provider - this is not under our control.
            </p>
            <p class="mt-6">
                Once the payment completes, the in-game currency will be added to your account automatically.
            </p>

            <div class="flex flex-row gap-2 mt-12">
                <x-front::button href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_SHOP) }}">
                    Back to the shop
                </x-front::button>
            </div>
        </div>
    </section>
@endsection
