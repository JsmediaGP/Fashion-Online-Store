<nav class="flex items-center gap-1 overflow-x-auto" aria-label="My account">
    <a href="{{ route('account.overview') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.overview') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Overview') }}</a>
    <a href="{{ route('account.orders.index') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.orders.*') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Orders') }}</a>
    <a href="{{ route('account.notifications.index') }}" class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('account.notifications.*') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Notifications') }}@if(auth()->user()->unreadNotifications()->exists()) <span class="ml-1 rounded-full bg-[#0B3D2E] px-1.5 py-0.5 text-[0.65rem] text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif</a>
    <a href="{{ route('profile.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('profile.edit') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Profile') }}</a>
    <a href="{{ route('security.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('security.edit') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Security') }}</a>
    <a href="{{ route('appearance.edit') }}" wire:navigate class="shrink-0 border-b-2 px-3 py-4 text-sm font-semibold transition {{ request()->routeIs('appearance.edit') ? 'border-[#0B3D2E] text-[#0B3D2E]' : 'border-transparent text-black/55 hover:text-[#1B1B1B]' }}">{{ __('Appearance') }}</a>
    <form method="POST" action="{{ route('logout') }}" class="ml-auto shrink-0">
        @csrf
        <button type="submit" class="px-3 py-4 text-sm font-semibold text-[#0B3D2E] transition hover:text-[#06271D]">{{ __('Log out') }}</button>
    </form>
</nav>
