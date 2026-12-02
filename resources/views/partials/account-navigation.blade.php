<nav class="flex items-center gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="My account" x-data x-init="const active = $el.querySelector('.designer-filter-pill-active'); if (active) $el.scrollLeft = active.offsetLeft - $el.offsetLeft - 16">
    <a href="{{ route('account.overview') }}" class="designer-filter-pill {{ request()->routeIs('account.overview') ? 'designer-filter-pill-active' : '' }}">{{ __('Overview') }}</a>
    <a href="{{ route('account.orders.index') }}" class="designer-filter-pill {{ request()->routeIs('account.orders.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Orders') }}</a>
    <a href="{{ route('account.custom-requests.index') }}" class="designer-filter-pill {{ request()->routeIs('account.custom-requests.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Custom requests') }}</a>
    <a href="{{ route('issues.index') }}" class="designer-filter-pill {{ request()->routeIs('issues.*', 'account.issues.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Returns') }}</a>
    <a href="{{ route('account.wishlist') }}" class="designer-filter-pill {{ request()->routeIs('account.wishlist') ? 'designer-filter-pill-active' : '' }}">{{ __('Saved') }}</a>
    <a href="{{ route('account.addresses.index') }}" class="designer-filter-pill {{ request()->routeIs('account.addresses.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Addresses') }}</a>
    <a href="{{ route('account.measurements.index') }}" class="designer-filter-pill {{ request()->routeIs('account.measurements.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Measurements') }}</a>
    <a href="{{ route('account.notifications.index') }}" class="designer-filter-pill {{ request()->routeIs('account.notifications.*') ? 'designer-filter-pill-active' : '' }}">{{ __('Notifications') }}@if(auth()->user()->unreadNotifications()->exists()) <span class="ml-1 rounded-full bg-asonex-wine px-1.5 py-0.5 text-[0.65rem] text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a>
    <a href="{{ route('profile.edit') }}" wire:navigate class="designer-filter-pill {{ request()->routeIs('profile.edit') ? 'designer-filter-pill-active' : '' }}">{{ __('Profile') }}</a>
    <a href="{{ route('security.edit') }}" wire:navigate class="designer-filter-pill {{ request()->routeIs('security.edit') ? 'designer-filter-pill-active' : '' }}">{{ __('Security') }}</a>
    <form method="POST" action="{{ route('logout') }}" class="ml-auto shrink-0">
        @csrf
        <button type="submit" class="designer-filter-pill">{{ __('Log out') }}</button>
    </form>
</nav>
