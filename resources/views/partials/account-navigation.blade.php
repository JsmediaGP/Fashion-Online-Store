<nav class="flex items-center gap-1 overflow-x-auto" aria-label="My account">
    <a href="{{ route('account.overview') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.overview') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Overview') }}</a>
    <a href="{{ route('account.orders.index') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.orders.*') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Orders') }}</a>
    <a href="{{ route('account.notifications.index') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.notifications.*') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Notifications') }}@if(auth()->user()->unreadNotifications()->exists()) <span class="ml-1 rounded-full bg-[#70263d] px-1.5 py-0.5 text-[0.65rem] text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a>
    <a href="{{ route('profile.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('profile.edit') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Profile') }}</a>
    <a href="{{ route('security.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('security.edit') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Security') }}</a>
    <a href="{{ route('appearance.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('appearance.edit') ? 'border-[#70263d] text-[#70263d]' : 'border-transparent text-black/55 hover:text-[#211c19]' }}">{{ __('Appearance') }}</a>
    <form method="POST" action="{{ route('logout') }}" class="ml-auto shrink-0">
        @csrf
        <button type="submit" class="px-3 py-4 text-sm font-semibold text-[#70263d] transition hover:text-[#501a2c]">{{ __('Log out') }}</button>
    </form>
</nav>
