@php
    $usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user());
@endphp

@if ($usesMarketplace)
    <x-layouts::marketplace :title="$title ?? 'My account'">
        <div class="min-h-[60vh] bg-asonex-ivory">
            <div class="mx-auto w-full max-w-5xl px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
                {{ $slot }}
            </div>
        </div>
    </x-layouts::marketplace>
@else
    <x-layouts::app :title="$title ?? null">
        @if (request()->routeIs('account.custom-requests.*', 'account.measurements.*', 'account.addresses.*'))
            <div class="asonex-light mx-auto w-full max-w-7xl rounded-[1.75rem] bg-asonex-ivory p-4 text-asonex-charcoal sm:p-6">{{ $slot }}</div>
        @else
            {{ $slot }}
        @endif
    </x-layouts::app>
@endif
