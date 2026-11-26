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
    <body class="min-h-screen {{ $usesEditorialPalette ? 'bg-[#f8f6f2] text-[#201c1a]' : 'bg-ivory text-plum-950' }} antialiased">
        <div class="grid min-h-dvh lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden overflow-hidden {{ $usesEditorialPalette ? 'bg-[#181513]' : 'bg-plum-950' }} lg:block">
                <img src="{{ asset('images/editorial/designers-studio.jpg') }}" alt="Nigerian fashion editorial" class="absolute inset-0 h-full w-full object-cover object-top {{ $usesEditorialPalette ? 'opacity-65 grayscale-[15%]' : 'opacity-80' }}" />
                <div class="absolute inset-0 {{ $usesEditorialPalette ? 'bg-linear-to-t from-[#181513] via-[#181513]/55 to-[#181513]/20' : 'bg-linear-to-t from-plum-950 via-plum-950/35 to-plum-950/10' }}"></div>
                <div class="relative flex h-full flex-col justify-between p-10 xl:p-14">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-white" wire:navigate>
                        <span class="flex size-11 items-center justify-center rounded-full bg-white/10 {{ $usesEditorialPalette ? 'text-[#c7a06a]' : 'text-saffron-400' }} backdrop-blur"><x-app-logo-icon class="size-7" /></span>
                        <span>
                            <span class="block font-display text-2xl font-semibold leading-none">FashionHub</span>
                            <span class="mt-1 block text-[0.65rem] font-semibold uppercase tracking-[0.28em] {{ $usesEditorialPalette ? 'text-[#c7a06a]' : 'text-saffron-400' }}">Nigeria</span>
                        </span>
                    </a>

                    <div class="max-w-xl text-white">
                        <p class="text-xs font-bold uppercase tracking-[0.22em] {{ $usesEditorialPalette ? 'text-[#c7a06a]' : 'text-saffron-400' }}">{{ $usesEditorialPalette ? $eyebrow : 'Fashion, closer to home' }}</p>
                        <h2 class="mt-4 font-display text-5xl leading-[1.02] tracking-tight xl:text-6xl">{{ $usesEditorialPalette ? $headlineFirst : 'Find your designer.' }}<br />{{ $usesEditorialPalette ? $headlineSecond : 'Find your fit.' }}</h2>
                        <p class="mt-5 max-w-lg text-base leading-7 text-white/70">{{ $usesEditorialPalette ? $supportingCopy : 'Shop independent Nigerian labels or work directly with a designer on something made for you.' }}</p>
                    </div>
                </div>
            </aside>

            <main class="flex min-h-dvh items-center px-5 py-10 sm:px-10 lg:px-14 xl:px-20">
                <div class="mx-auto w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-10 flex items-center gap-3 lg:hidden" wire:navigate>
                        <span class="flex size-10 items-center justify-center rounded-full {{ $usesEditorialPalette ? 'bg-[#201c1a] text-[#c7a06a]' : 'bg-plum-900 text-saffron-400' }}"><x-app-logo-icon class="size-6" /></span>
                        <span class="font-display text-2xl font-semibold">FashionHub NG</span>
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
