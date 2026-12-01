<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    @php
        $isRegistration = request()->routeIs('register');
        $isLogin = request()->routeIs('login');
        $usesEditorialPalette = $isRegistration || $isLogin;
        $eyebrow = $isRegistration ? 'Made in Nigeria' : 'Welcome back';
        $headlineFirst = $isRegistration ? 'Your style belongs here.' : 'Your wardrobe.';
        $headlineSecond = $isRegistration ? 'Let’s begin.' : 'Your designers.';
        $supportingCopy = $isRegistration
            ? 'One account to discover Nigerian labels, save your fit and connect with trusted designers.'
            : 'Return to independent Nigerian fashion, custom pieces and the designers you trust.';
    @endphp
    <head>
        @include('partials.head')
    </head>
    <body class="asonex-light min-h-screen bg-asonex-ivory text-asonex-charcoal antialiased">
        <div class="grid min-h-dvh lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden overflow-hidden bg-asonex-charcoal lg:block">
                <img src="{{ asset('images/editorial/designers-studio.jpg') }}" alt="Nigerian fashion editorial" class="absolute inset-0 h-full w-full object-cover object-top {{ $usesEditorialPalette ? 'opacity-65 grayscale-[15%]' : 'opacity-80' }}" />
                <div class="absolute inset-0 bg-linear-to-t from-asonex-charcoal via-asonex-emerald/65 to-asonex-charcoal/15"></div>
                <div class="relative flex h-full flex-col justify-between p-10 xl:p-14">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-white" wire:navigate>
                        <span class="flex size-11 items-center justify-center rounded-full bg-white/10 text-asonex-gold backdrop-blur"><x-app-logo-icon class="size-7" /></span>
                        <span>
                            <span class="asonex-wordmark block text-2xl leading-none">Asonex</span>
                            <span class="mt-1 block text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-asonex-gold">Nigeria</span>
                        </span>
                    </a>

                    <div class="max-w-xl text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-asonex-gold">{{ $usesEditorialPalette ? $eyebrow : 'Fashion, closer to home' }}</p>
                        <h2 class="mt-4 font-display text-5xl leading-[1.02] tracking-tight xl:text-6xl">{{ $usesEditorialPalette ? $headlineFirst : 'Find your designer.' }}<br />{{ $usesEditorialPalette ? $headlineSecond : 'Find your fit.' }}</h2>
                        <p class="mt-5 max-w-lg text-base leading-7 text-white/70">{{ $usesEditorialPalette ? $supportingCopy : 'Shop independent Nigerian labels or work directly with a designer on something made for you.' }}</p>
                    </div>
                </div>
            </aside>

            <main class="flex min-h-dvh items-center px-5 py-10 sm:px-10 lg:px-14 xl:px-20">
                <div class="mx-auto w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-10 flex items-center gap-3 lg:hidden" wire:navigate>
                        <span class="flex size-10 items-center justify-center rounded-full bg-asonex-emerald text-asonex-gold"><x-app-logo-icon class="size-6" /></span>
                        <span class="asonex-wordmark text-2xl">Asonex</span>
                    </a>
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
