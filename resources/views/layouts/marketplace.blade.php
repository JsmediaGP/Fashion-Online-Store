@props([
    'title' => 'Shop Nigerian fashion',
    'description' => 'Shop ready-to-wear and made-to-order pieces from independent Nigerian fashion designers.',
    'image' => null,
    'type' => 'website',
    'canonical' => null,
    'indexable' => null,
    'structuredData' => [],
])

@php
    $indexable ??= request()->routeIs('home', 'shop', 'products.show', 'designers.show', 'policies.*', 'contact.create');
    $canonical ??= url()->current();
    $shareTitle = $title === config('app.name') ? $title : $title.' - '.config('app.name');
    $description = Str::limit(Str::squish($description), 160);
    $image ??= asset('images/brand/share.jpg');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title, 'indexable' => $indexable])
        <meta name="description" content="{{ $description }}" />
        @if ($indexable)
            <link rel="canonical" href="{{ $canonical }}" />
        @endif
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="og:locale" content="en_NG" />
        <meta property="og:type" content="{{ $type }}" />
        <meta property="og:title" content="{{ $shareTitle }}" />
        <meta property="og:description" content="{{ $description }}" />
        <meta property="og:url" content="{{ $canonical }}" />
        <meta property="og:image" content="{{ $image }}" />
        <meta name="twitter:card" content="summary_large_image" />
        @if (config('marketplace.x_handle'))
            <meta name="twitter:site" content="{{ config('marketplace.x_handle') }}" />
        @endif
        @if ($indexable)
            @foreach ($structuredData as $item)
                <script type="application/ld+json">{!! json_encode($item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            @endforeach
        @endif
    </head>
    <body class="asonex-light min-h-screen bg-asonex-ivory text-asonex-charcoal antialiased">
        <div class="border-b border-asonex-gold/25 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 text-[0.7rem] font-semibold text-asonex-grey sm:px-6 lg:px-8">
                <a href="{{ route('designer.application') }}" class="inline-flex min-h-10 items-center transition hover:text-asonex-emerald">Sell on Asonex</a>
                <p class="hidden sm:block">Fashion made in Nigeria, delivered to your door</p>
                <span>Secure shopping</span>
            </div>
        </div>

        <header class="sticky top-0 z-40 border-b border-asonex-gold/20 bg-white/95 shadow-sm backdrop-blur">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 md:flex-nowrap lg:gap-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="Asonex home">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-asonex-emerald text-asonex-gold shadow-sm"><x-app-logo-icon class="size-8" /></span>
                    <span class="hidden sm:block">
                        <span class="asonex-wordmark block text-xl leading-none">Asonex</span>
                        <span class="mt-1 block text-[0.65rem] font-bold uppercase tracking-[0.24em] text-asonex-wine">Nigeria</span>
                    </span>
                </a>

                <form action="{{ route('home') }}" method="GET" class="order-last flex w-full min-w-0 basis-full rounded-xl border border-black/15 bg-asonex-ivory p-1 md:order-none md:basis-auto md:flex-1" role="search">
                    <label for="marketplace-search" class="sr-only">Search products and designers</label>
                    <span class="hidden items-center pl-3 text-black/60 sm:flex"><flux:icon.magnifying-glass class="size-5" /></span>
                    <input id="marketplace-search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" type="search" placeholder="Search fashion, designers and styles" class="min-h-10 min-w-0 flex-1 rounded-lg border-0 bg-transparent px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-asonex-emerald/30" />
                    <button class="min-h-10 rounded-lg bg-asonex-emerald px-4 py-2 text-xs font-bold text-white transition hover:bg-[#082F24] sm:px-6 sm:text-sm" type="submit">Search</button>
                </form>

                <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                    @auth
                        @php($usesMarketplace = auth()->user()->role === \App\Enums\UserRole::Customer && auth()->user()->onboarding_path !== 'designer')
                        @php($workspaceUrl = auth()->user()->role === \App\Enums\UserRole::Designer ? route('designer.studio') : route('dashboard'))
                        <a href="{{ route('account.notifications.index') }}" x-data x-on:click.prevent="$flux.modal('notifications').show(); $dispatch('notifications-opened')" aria-haspopup="dialog" class="relative flex size-11 items-center justify-center rounded-xl transition hover:bg-black/5" aria-label="Notifications">
                            <flux:icon.bell class="size-5" />
                            <livewire:notifications.badge :floating="true" />
                        </a>
                        @if ($usesMarketplace)<a href="{{ route('account.wishlist') }}" aria-label="Saved items" class="flex size-11 items-center justify-center rounded-xl transition hover:bg-black/5"><flux:icon.heart class="size-5" /></a>@endif
                        <a href="{{ $usesMarketplace ? route('account.overview') : $workspaceUrl }}" aria-label="{{ $usesMarketplace ? 'My account' : 'Workspace' }}" class="flex size-11 items-center justify-center gap-2 rounded-xl text-sm font-semibold transition hover:bg-black/5 md:w-auto md:px-3">
                            <flux:icon.user-circle class="size-5" />
                            <span class="hidden md:inline">{{ $usesMarketplace ? 'My account' : 'Workspace' }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl px-2.5 text-sm font-semibold transition hover:bg-black/5 sm:px-3">Log in</a>
                        <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center rounded-xl bg-asonex-charcoal px-3 text-sm font-semibold whitespace-nowrap text-white transition hover:bg-asonex-emerald sm:px-4">Sign up</a>
                    @endauth
                    <livewire:cart.indicator />
                </div>
            </div>

        </header>

        <nav class="z-30 border-b border-asonex-gold/20 bg-white lg:sticky lg:top-[4.3rem]" aria-label="Shop categories">
            <div class="mx-auto flex max-w-7xl items-center gap-x-1 overflow-x-auto px-3 text-xs font-semibold whitespace-nowrap [scrollbar-width:none] sm:justify-center sm:gap-x-3 sm:px-6 lg:gap-x-5 lg:px-8 [&::-webkit-scrollbar]:hidden [&>a]:inline-flex [&>a]:min-h-11 [&>a]:items-center [&>a]:px-2.5">
                <a href="{{ route('home') }}" class="text-asonex-emerald">All products</a>
                <a href="{{ route('home', ['type' => 'ready_to_wear']) }}" class="transition hover:text-asonex-emerald">Ready-to-wear</a>
                <a href="{{ route('home', ['type' => 'made_to_order']) }}" class="transition hover:text-asonex-emerald">Made-to-order</a>
                <a href="{{ route('home', ['sort' => 'newest']) }}" class="transition hover:text-asonex-emerald">New arrivals</a>
                <a href="{{ route('home', ['in_stock' => 1]) }}" class="transition hover:text-asonex-emerald">Available now</a>
            </div>
        </nav>

        <main>{{ $slot }}</main>

        <footer class="mt-16 border-t border-asonex-gold/30 bg-asonex-charcoal text-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:grid-cols-2 sm:px-8 lg:grid-cols-4">
                <div><img src="{{ asset('images/brand/asonex-logo.png') }}" alt="Asonex" class="h-14 w-auto" width="1200" height="234" loading="lazy" /><p class="mt-3 max-w-sm text-sm leading-6 text-white/70">A marketplace for discovering and ordering from independent Nigerian fashion designers.</p></div>
                <div><p class="text-sm font-bold">Shop</p><div class="mt-2 text-sm text-white/70"><a class="flex min-h-11 items-center hover:text-white" href="{{ route('home', ['type' => 'ready_to_wear']) }}">Ready-to-wear</a><a class="flex min-h-11 items-center hover:text-white" href="{{ route('home', ['type' => 'made_to_order']) }}">Made-to-order</a></div></div>
                <div><p class="text-sm font-bold">Designers</p><div class="mt-2 text-sm text-white/70"><a class="flex min-h-11 items-center hover:text-white" href="{{ route('designer.application') }}">Sell on Asonex</a><a class="flex min-h-11 items-center hover:text-white" href="{{ route('register', ['type' => 'designer']) }}">Create a designer account</a></div></div>
                <div><p class="text-sm font-bold">Help</p><div class="mt-2 text-sm text-white/70">@foreach (['help' => 'Help', 'returns' => 'Returns and refunds', 'terms' => 'Terms of use', 'privacy' => 'Privacy', 'designers' => 'Designer agreement'] as $page => $label)<a class="flex min-h-11 items-center hover:text-white" href="{{ route("policies.{$page}") }}">{{ $label }}</a>@endforeach<a class="flex min-h-11 items-center hover:text-white" href="{{ route('contact.create') }}">Contact us</a></div></div>
            </div>
            <div class="border-t border-white/10">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-5 text-xs text-white/70 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <p>&copy; {{ now()->year }} Asonex Nigeria. All rights reserved.</p>
                    <p>Payments secured by Paystack</p>
                </div>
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
