@php
    $usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user());
@endphp

<div class="relative mb-6 w-full">
    <flux:heading size="xl" level="1">{{ $usesMarketplace ? __('My account') : __('Settings') }}</flux:heading>
    <flux:subheading size="lg" class="mb-6">{{ __('Manage your profile and account settings') }}</flux:subheading>
    @unless ($usesMarketplace)<flux:separator variant="subtle" />@endunless
</div>
