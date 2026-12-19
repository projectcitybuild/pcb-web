@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')

@section('title', 'Donations')
@section('meta_description', 'Review your Project City Build donations and supporter status.')

@section('content')
    <section aria-labelledby="perks-heading">
        <x-front::account-page-header
            heading-id="perks-heading"
            eyebrow="Supporter benefits"
            title="Your perks"
            description="End dates extend automatically while a related subscription stays active."
        />

        @if ($donationPerks->isEmpty())
            <x-front::empty-state
                icon="gift"
                title="No perks yet"
                description="Any active supporter benefits will be listed here."
                class="mt-0!"
            />
        @else
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th scope="col" class="data-table__cell py-3">Perk</th>
                            <th scope="col" class="data-table__cell py-3">Status</th>
                            <th scope="col" class="data-table__cell py-3">Started</th>
                            <th scope="col" class="data-table__cell py-3">Ends</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($donationPerks as $perk)
                        <tr class="data-table__row">
                            <td class="data-table__cell whitespace-nowrap font-medium text-white">{{ ucfirst($perk->donationTier?->name ?? '—') }}</td>
                            <td class="data-table__cell">
                                @if ($perk->isActive())
                                    <x-front::account-badge tone="success">Active</x-front::account-badge>
                                @else
                                    <x-front::account-badge>Expired</x-front::account-badge>
                                @endif
                            </td>
                            <td class="data-table__cell data-table__muted whitespace-nowrap">
                                @if ($perk->donation?->created_at)
                                    <time datetime="{{ $perk->donation->created_at->toIso8601String() }}">{{ $perk->donation->created_at->format('j M Y') }}</time>
                                @else
                                    Unknown
                                @endif
                            </td>
                            <td class="data-table__cell data-table__muted whitespace-nowrap">
                                @if ($perk->expires_at === null)
                                    {{ $perk->isActive() ? 'Never' : '—' }}
                                @else
                                    <time datetime="{{ $perk->expires_at->toIso8601String() }}" title="{{ $perk->expires_at->format('j M Y, g:i A T') }}">{{ $perk->expires_at->format('j M Y') }}</time>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section aria-labelledby="donations-heading" class="mt-10">
        <x-front::account-page-header
            heading-id="donations-heading"
            eyebrow="Thank you for keeping us online"
            title="Donation history"
        >
            <x-slot:actions>
                <a href="{{ route(RoutesWebFront::FRONT_DONATE) }}" class="form-button form-button--small">
                    <x-front::account-icon name="heart" class="size-4" />
                    Donate
                </a>
            </x-slot:actions>
        </x-front::account-page-header>

        @if ($donations->isEmpty())
            <x-front::empty-state
                icon="credit-card"
                title="You have not made any donations"
                description="Your contributions will appear here."
                class="mt-0!"
            />
        @else
            <div class="data-table-wrap">
                <table class="data-table">
                    <thead class="data-table__head">
                        <tr>
                            <th scope="col" class="data-table__cell py-3">Date</th>
                            <th scope="col" class="data-table__cell py-3 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($donations as $donation)
                        <tr class="data-table__row">
                            <td class="data-table__cell data-table__muted whitespace-nowrap">
                                @if ($donation->created_at)
                                    <time datetime="{{ $donation->created_at->toIso8601String() }}" title="{{ $donation->created_at->format('j M Y, g:i A T') }}">{{ $donation->created_at->format('j M Y') }}</time>
                                @else
                                    Unknown
                                @endif
                            </td>
                            <td class="data-table__cell whitespace-nowrap text-right font-semibold tabular-nums text-amber-200">
                                {{ $donation->formattedPaidAmount() }}
                                <span class="font-normal text-gray-400">{{ strtoupper($donation->payment?->paid_currency ?? '') }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
