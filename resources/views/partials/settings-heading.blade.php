@php
    $usesMarketplace = app(\App\Services\AuthenticationRedirector::class)->usesMarketplace(auth()->user());
@endphp

<header class="designer-page-header mb-5 w-full">
    <p class="designer-eyebrow">{{ $usesMarketplace ? __('My account') : __('Settings') }}</p>
    <h1 class="designer-page-title">{{ $usesMarketplace ? __('Account settings') : __('Your settings') }}</h1>
    <p class="designer-page-copy">{{ __('Manage your profile and account settings') }}</p>
</header>
