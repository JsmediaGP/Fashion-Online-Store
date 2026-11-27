@php
    $usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user());
@endphp

@if ($usesMarketplace)
    <div class="overflow-hidden rounded-md bg-white shadow-sm ring-1 ring-black/5">
        <div class="border-b border-black/10 px-4 sm:px-6">
            @include('partials.account-navigation')
        </div>

        <div class="px-5 py-6 sm:px-8 sm:py-8">
            <flux:heading size="lg">{{ $heading ?? '' }}</flux:heading>
            <flux:subheading class="mt-1">{{ $subheading ?? '' }}</flux:subheading>

            <div class="mt-6 w-full max-w-xl">
                {{ $slot }}
            </div>
        </div>
    </div>
@else
    <div class="flex items-start max-md:flex-col">
        <div class="me-10 w-full pb-4 md:w-[220px]">
            <flux:navlist aria-label="{{ __('Settings') }}">
                <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
                <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('Security') }}</flux:navlist.item>
                <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
            </flux:navlist>
        </div>

        <flux:separator class="md:hidden" />

        <div class="flex-1 self-stretch max-md:pt-6">
            <flux:heading>{{ $heading ?? '' }}</flux:heading>
            <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

            <div class="mt-5 w-full max-w-lg">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
