@php($isDesigner = auth()->user()->role === \App\Enums\UserRole::Designer)

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-asonex-ivory text-asonex-charcoal">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-asonex-gold/20 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ $isDesigner ? route('designer.studio') : route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    @if ($isDesigner)
                        <flux:sidebar.item icon="home" :href="route('designer.studio')" :current="request()->routeIs('designer.studio')" wire:navigate>
                            {{ __('Overview') }}
                        </flux:sidebar.item>
                    @else
                        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>
                    @endif
                    @if (auth()->user()->canReviewDesignerApplications())
                        <flux:sidebar.item icon="clipboard-document-check" :href="route('admin.designer-applications.index')" :current="request()->routeIs('admin.designer-applications.*')" wire:navigate>
                            {{ __('Designer reviews') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="squares-2x2" :href="route('admin.categories.index')" :current="request()->routeIs('admin.categories.*')" wire:navigate>
                            {{ __('Product categories') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="receipt-refund" :href="route('admin.cancellation-requests.index')" :current="request()->routeIs('admin.cancellation-requests.*')">
                            {{ __('Cancellations & refunds') }}
                        </flux:sidebar.item>
                    @elseif (auth()->user()->role === \App\Enums\UserRole::Designer)
                        <flux:sidebar.item icon="identification" :href="route('designer.business-profile')" :current="request()->routeIs('designer.business-profile')" wire:navigate>
                            {{ __('Business profile') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="shopping-bag" :href="route('designer.products.index')" :current="request()->routeIs('designer.products.*')" wire:navigate>
                            {{ __('Products') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('designer.orders.index')" :current="request()->routeIs('designer.orders.*')" wire:navigate>
                            {{ __('Orders') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="scissors" :href="route('designer.custom-requests.index')" :current="request()->routeIs('designer.custom-requests.*')">
                            {{ __('Custom requests') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="bell" :href="route('account.notifications.index')" :current="request()->routeIs('account.notifications.*')">
                            {{ __('Notifications') }}@if(auth()->user()->unreadNotifications()->exists()) ({{ auth()->user()->unreadNotifications()->count() }})@endif
                        </flux:sidebar.item>
                    @else
                        <flux:sidebar.item icon="document-text" :href="route('designer.application')" :current="request()->routeIs('designer.application')" wire:navigate>
                            {{ auth()->user()->designerApplication ? __('Designer application') : __('Become a designer') }}
                        </flux:sidebar.item>
                    @endif
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-asonex-gold/20 bg-white lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
