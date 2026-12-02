@php
    $isDesigner = auth()->user()->role === \App\Enums\UserRole::Designer;
    $designerProfile = $isDesigner ? auth()->user()->designerProfile : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-asonex-ivory text-asonex-charcoal dark:bg-zinc-950 dark:text-white">
        <flux:sidebar sticky collapsible="mobile" class="designer-sidebar border-e border-asonex-gold/20 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ $isDesigner ? route('designer.studio') : route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @if ($isDesigner)
                    <div class="mb-4 hidden rounded-2xl border border-asonex-gold/20 bg-asonex-ivory/70 p-3 in-data-flux-sidebar-on-mobile:block in-data-flux-sidebar-collapsed-desktop:hidden dark:bg-white/5 lg:block">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-asonex-emerald font-display text-lg font-bold text-asonex-gold">
                                @if ($designerProfile?->logo_path)
                                    <img src="{{ asset('storage/'.$designerProfile->logo_path) }}" alt="" class="size-full object-cover" />
                                @else
                                    {{ str($designerProfile?->brand_name ?? auth()->user()->name)->substr(0, 1)->upper() }}
                                @endif
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-bold text-asonex-charcoal dark:text-white">{{ $designerProfile?->brand_name ?? auth()->user()->name }}</span>
                                <span class="mt-0.5 block text-xs text-asonex-grey dark:text-zinc-400">Designer workspace</span>
                            </span>
                        </div>
                    </div>
                @endif

                <flux:sidebar.group :heading="$isDesigner ? __('Manage studio') : __('Platform')" class="grid gap-0.5">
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
                        @can('manage-users')
                            <flux:sidebar.item icon="users" :href="route('admin.users.index')" :current="request()->routeIs('admin.users.*')" wire:navigate>
                                {{ __('Users') }}
                            </flux:sidebar.item>
                        @endcan
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.orders.index')" :current="request()->routeIs('admin.orders.*')" wire:navigate>
                            {{ __('Orders') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="scissors" :href="route('admin.custom-orders.index')" :current="request()->routeIs('admin.custom-orders.*')" wire:navigate>
                            {{ __('Custom orders') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="chat-bubble-left-right" :href="route('admin.support-messages.index')" :current="request()->routeIs('admin.support-messages.*')" wire:navigate>
                            {{ __('Messages') }}
                        </flux:sidebar.item>
                        @can('view-payments')
                            <flux:sidebar.item icon="chart-bar" :href="route('admin.reports.index')" :current="request()->routeIs('admin.reports.*')">
                                {{ __('Reports') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="ticket" :href="route('admin.coupons.index')" :current="request()->routeIs('admin.coupons.*')" wire:navigate>
                                {{ __('Coupons') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="credit-card" :href="route('admin.payments.index')" :current="request()->routeIs('admin.payments.*')" wire:navigate>
                                {{ __('Payments') }}
                            </flux:sidebar.item>
                            <flux:sidebar.item icon="banknotes" :href="route('admin.payouts.index')" :current="request()->routeIs('admin.payouts.*')" wire:navigate>
                                {{ __('Payouts') }}
                            </flux:sidebar.item>
                        @endcan
                        <flux:sidebar.item icon="shopping-bag" :href="route('admin.products.index')" :current="request()->routeIs('admin.products.*')" wire:navigate>
                            {{ __('Products') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="squares-2x2" :href="route('admin.categories.index')" :current="request()->routeIs('admin.categories.*')" wire:navigate>
                            {{ __('Product categories') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="scale" :href="route('issues.index')" :current="request()->routeIs('issues.*')">
                            {{ __('Disputes') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="receipt-refund" :href="route('admin.cancellation-requests.index')" :current="request()->routeIs('admin.cancellation-requests.*')">
                            {{ __('Cancellations') }}
                        </flux:sidebar.item>
                        @can('view-audit-log')
                            <flux:sidebar.item icon="document-magnifying-glass" :href="route('admin.audit-log.index')" :current="request()->routeIs('admin.audit-log.*')" wire:navigate>
                                {{ __('Audit log') }}
                            </flux:sidebar.item>
                        @endcan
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
                        <flux:sidebar.item icon="calendar-days" :href="route('designer.availability')" :current="request()->routeIs('designer.availability')" wire:navigate>
                            {{ __('Availability') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="banknotes" :href="route('designer.earnings')" :current="request()->routeIs('designer.earnings', 'designer.payout-account')" wire:navigate>
                            {{ __('Earnings') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="arrow-uturn-left" :href="route('issues.index')" :current="request()->routeIs('issues.*')">
                            {{ __('Returns & problems') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="scissors" :href="route('designer.custom-requests.index')" :current="request()->routeIs('designer.custom-requests.*')">
                            {{ __('Custom requests') }}
                        </flux:sidebar.item>
                    @else
                        <flux:sidebar.item icon="document-text" :href="route('designer.application')" :current="request()->routeIs('designer.application')" wire:navigate>
                            {{ auth()->user()->designerApplication ? __('Designer application') : __('Become a designer') }}
                        </flux:sidebar.item>
                    @endif
                    <flux:sidebar.item icon="bell" :href="route('account.notifications.index')" :current="request()->routeIs('account.notifications.*')" x-data x-on:click.prevent="$flux.modal('notifications').show(); $dispatch('notifications-opened')" aria-haspopup="dialog">
                        <span class="flex w-full items-center justify-between gap-3">{{ __('Notifications') }} <livewire:notifications.badge /></span>
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-asonex-gold/20 bg-white lg:hidden dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            @if ($isDesigner)
                <div class="ml-2 min-w-0">
                    <p class="truncate text-sm font-bold text-asonex-emerald dark:text-white">{{ $designerProfile?->brand_name ?? 'Designer studio' }}</p>
                    <p class="text-[0.68rem] font-bold uppercase tracking-[0.12em] text-asonex-wine dark:text-asonex-gold">Asonex studio</p>
                </div>
            @endif

            <flux:spacer />

            <a href="{{ route('account.notifications.index') }}" x-data x-on:click.prevent="$flux.modal('notifications').show(); $dispatch('notifications-opened')" aria-haspopup="dialog" class="relative flex size-11 items-center justify-center rounded-xl text-asonex-charcoal transition hover:bg-black/5 dark:text-white dark:hover:bg-white/10" aria-label="Notifications">
                <flux:icon.bell class="size-5" />
                <livewire:notifications.badge :floating="true" />
            </a>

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

        <livewire:notifications.modal />

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
