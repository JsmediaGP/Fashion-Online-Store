<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ?? 'Shop Nigerian fashion'])
        <meta name="description" content="Shop ready-to-wear and made-to-order pieces from independent Nigerian fashion designers." />
    </head>
    <body class="asonex-light min-h-screen bg-asonex-ivory text-asonex-charcoal antialiased">
        <div class="border-b border-asonex-gold/25 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2 text-[0.65rem] font-semibold text-asonex-grey sm:px-6 sm:text-[0.7rem] lg:px-8">
                <a href="{{ route('designer.application') }}" class="transition hover:text-asonex-emerald">Sell on Asonex</a>
                <p class="hidden sm:block">Fashion made in Nigeria, delivered to your door</p>
                <span>Secure shopping</span>
            </div>
        </div>

        <header class="sticky top-0 z-40 border-b border-asonex-gold/20 bg-white/95 shadow-sm backdrop-blur">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:flex-nowrap sm:px-6 lg:gap-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Asonex home">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-asonex-emerald text-asonex-gold shadow-sm"><x-app-logo-icon class="size-6" /></span>
                    <span class="hidden sm:block">
                        <span class="asonex-wordmark block text-xl leading-none">Asonex</span>
                        <span class="mt-1 block text-[0.55rem] font-bold uppercase tracking-[0.24em] text-asonex-wine">Nigeria</span>
                    </span>
                </a>

                <form action="{{ route('home') }}" method="GET" class="order-last flex w-full basis-full rounded-xl border border-black/15 bg-asonex-ivory p-1 sm:order-none sm:basis-auto sm:flex-1" role="search">
                    <label for="marketplace-search" class="sr-only">Search products and designers</label>
                    <span class="flex items-center pl-3 text-black/55"><flux:icon.magnifying-glass class="size-5" /></span>
                    <input id="marketplace-search" name="q" value="{{ request('q') }}" type="search" placeholder="Search fashion, designers and styles" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm outline-none focus:ring-0" />
                    <button class="rounded-lg bg-asonex-emerald px-4 py-2 text-xs font-bold text-white transition hover:bg-[#082F24] sm:px-6 sm:text-sm" type="submit">Search</button>
                </form>

                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    @auth
                        @php($usesMarketplace = auth()->user()->role === \App\Enums\UserRole::Customer && auth()->user()->onboarding_path !== 'designer')
                        @php($workspaceUrl = auth()->user()->role === \App\Enums\UserRole::Designer ? route('designer.studio') : route('dashboard'))
                        <a href="{{ route('account.notifications.index') }}" x-data x-on:click.prevent="$flux.modal('notifications').show(); $dispatch('notifications-opened')" aria-haspopup="dialog" class="relative flex size-10 items-center justify-center rounded-xl transition hover:bg-black/5" aria-label="Notifications">
                            <flux:icon.bell class="size-5" />
                            <livewire:notifications.badge :floating="true" />
                        </a>
                        <a href="{{ $usesMarketplace ? route('account.overview') : $workspaceUrl }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold transition hover:bg-black/5 md:flex md:items-center md:gap-2">
                            <flux:icon.user-circle class="size-5" />
                            <span>{{ $usesMarketplace ? 'My account' : 'Workspace' }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold transition hover:bg-black/5 md:inline-flex">Log in</a>
                        <a href="{{ route('register') }}" class="hidden rounded-xl bg-asonex-charcoal px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-asonex-emerald sm:inline-flex">Sign up</a>
                    @endauth
                    <livewire:cart.indicator />
                </div>
            </div>

            <nav class="border-t border-black/5" aria-label="Shop categories">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-4 gap-y-2 px-3 py-3 text-center text-[0.7rem] font-semibold sm:gap-x-7 sm:px-6 sm:text-xs lg:gap-x-9 lg:px-8">
                    <a href="{{ route('home') }}" class="text-asonex-emerald">All products</a>
                    <a href="{{ route('home', ['type' => 'ready_to_wear']) }}" class="transition hover:text-asonex-emerald">Ready-to-wear</a>
                    <a href="{{ route('home', ['type' => 'made_to_order']) }}" class="transition hover:text-asonex-emerald">Made-to-order</a>
                    <a href="{{ route('home', ['sort' => 'newest']) }}" class="transition hover:text-asonex-emerald">New arrivals</a>
                    <a href="{{ route('home', ['in_stock' => 1]) }}" class="transition hover:text-asonex-emerald">Available now</a>
                </div>
            </nav>
        </header>

        <main>{{ $slot }}</main>

        <footer class="mt-16 border-t border-asonex-gold/30 bg-asonex-charcoal text-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:grid-cols-3 sm:px-8">
                <div><p class="asonex-wordmark text-2xl">Asonex Nigeria</p><p class="mt-3 max-w-sm text-sm leading-6 text-white/60">A marketplace for discovering and ordering from independent Nigerian fashion designers.</p></div>
                <div><p class="text-sm font-bold">Shop</p><div class="mt-3 space-y-2 text-sm text-white/60"><a class="block hover:text-white" href="{{ route('home', ['type' => 'ready_to_wear']) }}">Ready-to-wear</a><a class="block hover:text-white" href="{{ route('home', ['type' => 'made_to_order']) }}">Made-to-order</a></div></div>
                <div><p class="text-sm font-bold">Designers</p><div class="mt-3 space-y-2 text-sm text-white/60"><a class="block hover:text-white" href="{{ route('designer.application') }}">Sell on Asonex</a><a class="block hover:text-white" href="{{ route('register', ['type' => 'designer']) }}">Create a designer account</a></div></div>
            </div>
        </footer>

        @auth
            <livewire:notifications.modal />
        @endauth

        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
