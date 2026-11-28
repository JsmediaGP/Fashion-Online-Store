<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title ?? 'Shop Nigerian fashion'])
        <meta name="description" content="Shop ready-to-wear and made-to-order pieces from independent Nigerian fashion designers." />
    </head>
    <body class="min-h-screen bg-[#f7f5f1] text-[#211c19] antialiased">
        <div class="border-b border-[#eadfd5] bg-[#fffaf5]">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-2 text-[0.7rem] font-semibold text-[#6e5c51] sm:px-6 lg:px-8">
                <a href="{{ route('designer.application') }}" class="transition hover:text-[#7a2944]">Sell on FashionHub</a>
                <p class="hidden sm:block">Fashion made in Nigeria, delivered to your door</p>
                <span>Secure shopping</span>
            </div>
        </div>

        <header class="sticky top-0 z-40 border-b border-black/10 bg-white/95 shadow-sm backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:gap-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="FashionHub home">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-[#70263d] text-[#f2cf9f]"><x-app-logo-icon class="size-6" /></span>
                    <span class="hidden sm:block">
                        <span class="block font-display text-xl font-semibold leading-none">FashionHub</span>
                        <span class="mt-1 block text-[0.55rem] font-bold uppercase tracking-[0.24em] text-[#8b5e3c]">Nigeria</span>
                    </span>
                </a>

                <form action="{{ route('home') }}" method="GET" class="order-last flex w-full basis-full rounded-xl border border-black/15 bg-[#faf9f7] p-1 sm:order-none sm:basis-auto sm:flex-1" role="search">
                    <label for="marketplace-search" class="sr-only">Search products and designers</label>
                    <span class="flex items-center pl-3 text-black/40"><flux:icon.magnifying-glass class="size-5" /></span>
                    <input id="marketplace-search" name="q" value="{{ request('q') }}" type="search" placeholder="Search fashion, designers and styles" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm outline-none focus:ring-0" />
                    <button class="rounded-lg bg-[#70263d] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#5e1f34] sm:px-6 sm:text-sm" type="submit">Search</button>
                </form>

                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    @auth
                        @php($usesMarketplace = auth()->user()->role === \App\Enums\UserRole::Customer && auth()->user()->onboarding_path !== 'designer')
                        <a href="{{ route('account.notifications.index') }}" class="relative flex size-10 items-center justify-center rounded-xl transition hover:bg-black/5" aria-label="Notifications">
                            <flux:icon.bell class="size-5" />
                            @if (auth()->user()->unreadNotifications()->exists())<span class="absolute right-1 top-1 flex min-w-4 items-center justify-center rounded-full bg-[#70263d] px-1 text-[0.6rem] font-bold leading-4 text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>@endif
                        </a>
                        <a href="{{ $usesMarketplace ? route('account.overview') : route('dashboard') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold transition hover:bg-black/5 md:flex md:items-center md:gap-2">
                            <flux:icon.user-circle class="size-5" />
                            <span>{{ $usesMarketplace ? 'My account' : 'Workspace' }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold transition hover:bg-black/5 md:inline-flex">Log in</a>
                        <a href="{{ route('register') }}" class="hidden rounded-xl bg-[#211c19] px-4 py-2.5 text-sm font-semibold text-white sm:inline-flex">Sign up</a>
                    @endauth
                    <livewire:cart.indicator />
                </div>
            </div>

            <nav class="border-t border-black/5" aria-label="Shop categories">
                <div class="mx-auto flex max-w-7xl items-center gap-6 overflow-x-auto px-4 py-2.5 text-xs font-semibold sm:px-6 lg:px-8">
                    <a href="{{ route('home') }}" class="shrink-0 text-[#70263d]">All products</a>
                    <a href="{{ route('home', ['type' => 'ready_to_wear']) }}" class="shrink-0 hover:text-[#70263d]">Ready-to-wear</a>
                    <a href="{{ route('home', ['type' => 'made_to_order']) }}" class="shrink-0 hover:text-[#70263d]">Made-to-order</a>
                    <a href="{{ route('home', ['sort' => 'newest']) }}" class="shrink-0 hover:text-[#70263d]">New arrivals</a>
                    <a href="{{ route('home', ['in_stock' => 1]) }}" class="shrink-0 hover:text-[#70263d]">Available now</a>
                    @guest<a href="{{ route('login') }}" class="ml-auto shrink-0 md:hidden">My account</a>@endguest
                </div>
            </nav>
        </header>

        <main>{{ $slot }}</main>

        <footer class="mt-16 border-t border-black/10 bg-[#211c19] text-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:grid-cols-3 sm:px-8">
                <div><p class="font-display text-2xl font-semibold">FashionHub Nigeria</p><p class="mt-3 max-w-sm text-sm leading-6 text-white/60">A marketplace for discovering and ordering from independent Nigerian fashion designers.</p></div>
                <div><p class="text-sm font-bold">Shop</p><div class="mt-3 space-y-2 text-sm text-white/60"><a class="block hover:text-white" href="{{ route('home', ['type' => 'ready_to_wear']) }}">Ready-to-wear</a><a class="block hover:text-white" href="{{ route('home', ['type' => 'made_to_order']) }}">Made-to-order</a></div></div>
                <div><p class="text-sm font-bold">Designers</p><div class="mt-3 space-y-2 text-sm text-white/60"><a class="block hover:text-white" href="{{ route('designer.application') }}">Sell on FashionHub</a><a class="block hover:text-white" href="{{ route('register', ['type' => 'designer']) }}">Create a designer account</a></div></div>
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
