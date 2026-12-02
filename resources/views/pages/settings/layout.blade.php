@php
    $usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user());
@endphp

@if ($usesMarketplace)
    <div class="designer-panel overflow-hidden">
        <div class="border-b border-asonex-gold/20 p-2">
            @include('partials.account-navigation')
        </div>

        <div class="px-5 py-6 sm:px-8 sm:py-8">
            <nav class="mb-6 flex gap-1 border-b border-asonex-gold/20" aria-label="{{ __('Settings') }}">
                @foreach (['profile.edit' => __('Profile'), 'security.edit' => __('Security')] as $settingsRoute => $settingsLabel)
                    <a href="{{ route($settingsRoute) }}" wire:navigate @class(['-mb-px inline-flex min-h-11 items-center border-b-2 px-3 text-sm font-semibold transition', 'border-asonex-emerald text-asonex-emerald' => request()->routeIs($settingsRoute), 'border-transparent text-black/60 hover:text-asonex-emerald' => ! request()->routeIs($settingsRoute)]) @if (request()->routeIs($settingsRoute)) aria-current="page" @endif>{{ $settingsLabel }}</a>
                @endforeach
            </nav>

            <flux:heading size="lg">{{ $heading ?? '' }}</flux:heading>
            <flux:subheading class="mt-1">{{ $subheading ?? '' }}</flux:subheading>

            <div class="mt-6 w-full max-w-xl">
                {{ $slot }}
            </div>
        </div>
    </div>
@else
    <div class="designer-panel flex items-start p-5 max-md:flex-col sm:p-8">
        <div class="me-10 w-full pb-4 md:w-[220px]">
            <flux:navlist aria-label="{{ __('Settings') }}">
                <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
                <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('Security') }}</flux:navlist.item>
                <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
            </flux:navlist>
        </div>

        <flux:separator class="md:hidden" />

        <div class="min-w-0 flex-1 self-stretch max-md:pt-6">
            <flux:heading>{{ $heading ?? '' }}</flux:heading>
            <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

            <div class="mt-5 w-full max-w-lg">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
