<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => 'Nigerian fashion, made for you'])
        <meta name="description" content="Shop ready-to-wear pieces and commission made-to-measure clothing from Nigerian fashion designers." />
    </head>
    <body class="bg-ivory text-plum-950 antialiased">
        <div class="bg-plum-950 px-4 py-2.5 text-center text-sm font-medium text-white">
            Made in Nigeria. Designed for every expression.
        </div>

        <header class="relative z-20 border-b border-plum-900/10 bg-ivory/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 lg:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="FashionHub NG home">
                    <span class="flex size-11 items-center justify-center rounded-full bg-plum-900 text-saffron-400">
                        <x-app-logo-icon class="size-7" />
                    </span>
                    <span>
                        <span class="block font-display text-xl font-semibold leading-none tracking-tight">FashionHub</span>
                        <span class="mt-1 block text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-clay-600">Nigeria</span>
                    </span>
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium lg:flex" aria-label="Main navigation">
                    <a href="{{ route('shop') }}" class="transition hover:text-clay-600">Shop</a>
                    <a href="#custom" class="transition hover:text-clay-600">Made to measure</a>
                    <a href="#designers" class="transition hover:text-clay-600">For designers</a>
                    <a href="#how-it-works" class="transition hover:text-clay-600">How it works</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-full border border-plum-900/20 px-5 py-2.5 text-sm font-semibold transition hover:bg-plum-900 hover:text-white">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="hidden text-sm font-semibold sm:block">Log in</a>
                        <a href="{{ route('register') }}" class="rounded-full bg-plum-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-plum-800">Create account</a>
                    @endauth
                </div>
            </div>
        </header>

        <main>
            <section class="overflow-hidden border-b border-plum-900/10">
                <div class="mx-auto grid max-w-7xl lg:min-h-[46rem] lg:grid-cols-[0.92fr_1.08fr]">
                    <div class="flex items-center px-5 py-16 sm:px-8 lg:px-10 lg:py-24 xl:px-16">
                        <div class="max-w-xl">
                            <p class="mb-6 flex items-center gap-3 text-xs font-bold uppercase tracking-[0.24em] text-clay-600">
                                <span class="h-px w-10 bg-clay-500"></span>
                                The new home of Nigerian fashion
                            </p>
                            <h1 class="font-display text-5xl font-medium leading-[0.95] tracking-[-0.045em] text-plum-950 sm:text-6xl lg:text-7xl xl:text-[5.4rem]">
                                Wear what feels like <em class="font-normal text-clay-600">you.</em>
                            </h1>
                            <p class="mt-7 max-w-lg text-lg leading-8 text-plum-900/70">
                                Discover ready-to-wear collections and commission one-of-one pieces from Nigerian designers—without losing the personal touch.
                            </p>
                            <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                                <a href="{{ route('shop') }}" class="rounded-full bg-plum-900 px-7 py-3.5 text-center text-sm font-bold text-white transition hover:bg-plum-800">Explore collections</a>
                                <a href="#custom" class="rounded-full border border-plum-900/25 px-7 py-3.5 text-center text-sm font-bold transition hover:border-plum-900 hover:bg-white">Commission a designer</a>
                            </div>
                            <div class="mt-10 flex flex-wrap gap-x-7 gap-y-3 text-sm text-plum-900/65">
                                <span class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-clay-500"></span>Verified designer applications</span>
                                <span class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-saffron-400"></span>Pickup or delivery</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative min-h-[35rem] bg-plum-900 lg:min-h-full">
                        <img src="{{ asset('images/editorial/hero-abuja.jpg') }}" alt="Nigerian model wearing an elegant green outfit in Abuja" class="absolute inset-0 h-full w-full object-cover object-[center_30%]" />
                        <div class="absolute inset-0 bg-linear-to-t from-plum-950/65 via-transparent to-plum-950/5"></div>
                        <div class="absolute bottom-6 left-6 right-6 flex items-end justify-between text-white sm:bottom-8 sm:left-8 sm:right-8">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-saffron-400">Editorial edit</p>
                                <p class="mt-2 font-display text-3xl">Tradition, re-cut.</p>
                            </div>
                            <span class="hidden rounded-full border border-white/40 bg-black/10 px-4 py-2 text-xs font-semibold backdrop-blur sm:block">Abuja, Nigeria</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="border-b border-plum-900/10 bg-white" aria-label="Marketplace services">
                <div class="mx-auto grid max-w-7xl grid-cols-2 divide-x divide-y divide-plum-900/10 lg:grid-cols-4 lg:divide-y-0">
                    @foreach ([
                        ['Ready to wear', 'Find it. Love it. Wear it.'],
                        ['Made to measure', 'Your fit, carefully recorded.'],
                        ['Nigerian designers', 'Independent talent in one place.'],
                        ['Flexible fulfilment', 'Choose pickup or delivery.'],
                    ] as [$title, $text])
                        <div class="px-5 py-7 sm:px-8">
                            <p class="font-display text-xl font-semibold">{{ $title }}</p>
                            <p class="mt-1 text-sm text-plum-900/60">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section id="collections" class="px-5 py-20 sm:px-8 lg:py-28">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.22em] text-clay-600">Shop by mood</p>
                            <h2 class="mt-3 max-w-2xl font-display text-4xl leading-tight tracking-tight sm:text-5xl">Pieces with somewhere to go.</h2>
                        </div>
                        <p class="max-w-md text-base leading-7 text-plum-900/65">From everyday ease to the outfit that owns the room, discover collections made by designers who understand how Nigeria dresses.</p>
                    </div>

                    <div class="grid gap-5 md:grid-cols-12 md:grid-rows-[21rem_12rem]">
                        <article class="group relative overflow-hidden rounded-[2rem] md:col-span-7 md:row-span-2">
                            <img src="{{ asset('images/editorial/designers-studio.jpg') }}" alt="Two women wearing elegant Nigerian fashion" class="h-full min-h-[32rem] w-full object-cover object-top transition duration-700 group-hover:scale-[1.03] md:min-h-0" />
                            <div class="absolute inset-0 bg-linear-to-t from-plum-950/80 via-transparent to-transparent"></div>
                            <div class="absolute bottom-0 p-7 text-white sm:p-9">
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-saffron-400">Occasion wear</p>
                                <h3 class="mt-2 font-display text-4xl">Arrive beautifully.</h3>
                                <p class="mt-2 max-w-md text-sm leading-6 text-white/75">Statement dresses, modest silhouettes and elevated sets for moments worth dressing for.</p>
                            </div>
                        </article>

                        <article class="rounded-[2rem] bg-forest-700 p-7 text-white md:col-span-5 sm:p-9">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-saffron-400">Everyday edit</p>
                            <h3 class="mt-4 max-w-sm font-display text-4xl leading-tight">Easy pieces. Strong point of view.</h3>
                            <p class="mt-4 max-w-sm text-sm leading-6 text-white/70">Co-ords, kaftans, shirts and relaxed shapes made for repeat wear.</p>
                        </article>

                        <article class="relative overflow-hidden rounded-[2rem] bg-clay-500 md:col-span-5">
                            <img src="{{ asset('images/editorial/model-lagos.jpg') }}" alt="Contemporary Nigerian fashion portrait in Lagos" class="absolute right-0 top-0 h-full w-1/2 object-cover object-top" />
                            <div class="relative z-10 flex h-full w-[58%] items-end bg-linear-to-r from-clay-500 via-clay-500 to-transparent p-7 text-white">
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-plum-950">New voices</p>
                                    <h3 class="mt-2 font-display text-3xl leading-none">Meet the designers shaping now.</h3>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section id="custom" class="bg-plum-950 px-5 py-20 text-white sm:px-8 lg:py-28">
                <div class="mx-auto grid max-w-7xl gap-14 lg:grid-cols-[0.8fr_1.2fr] lg:items-center">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-saffron-400">Made to measure</p>
                        <h2 class="mt-4 font-display text-5xl leading-[1.02] tracking-tight sm:text-6xl">Your idea.<br /><em class="font-normal text-clay-400">Made real.</em></h2>
                        <p class="mt-6 max-w-lg text-lg leading-8 text-white/65">Share the occasion, your measurements, fabric preference and reference style. Your selected designer reviews everything before sending a clear quote and timeline.</p>
                        <a href="{{ route('register') }}" class="mt-8 inline-flex rounded-full bg-saffron-400 px-7 py-3.5 text-sm font-bold text-plum-950 transition hover:bg-white">Create a measurement profile</a>
                    </div>

                    <div id="how-it-works" class="grid gap-px overflow-hidden rounded-[2rem] bg-white/15 sm:grid-cols-2">
                        @foreach ([
                            ['01', 'Describe the piece', 'Choose the garment, occasion, preferred date and fabric arrangement.'],
                            ['02', 'Add your fit', 'Save guided measurements once, then choose the right snapshot for every order.'],
                            ['03', 'Agree the details', 'Review an itemised quote, production timeline and fulfilment method.'],
                            ['04', 'Follow the making', 'See useful production updates, then collect or receive your finished piece.'],
                        ] as [$number, $title, $description])
                            <article class="bg-plum-900 p-7 sm:p-9">
                                <span class="font-display text-3xl text-saffron-400">{{ $number }}</span>
                                <h3 class="mt-8 font-display text-2xl">{{ $title }}</h3>
                                <p class="mt-3 text-sm leading-6 text-white/60">{{ $description }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="designers" class="px-5 py-20 sm:px-8 lg:py-28">
                <div class="mx-auto max-w-7xl overflow-hidden rounded-[2.5rem] bg-saffron-400">
                    <div class="grid lg:grid-cols-[1.1fr_0.9fr]">
                        <div class="p-8 sm:p-12 lg:p-16">
                            <p class="text-xs font-bold uppercase tracking-[0.22em] text-plum-800">Built for independent designers</p>
                            <h2 class="mt-4 max-w-2xl font-display text-5xl leading-[1.02] tracking-tight text-plum-950 sm:text-6xl">Your craft deserves more than a DM thread.</h2>
                            <p class="mt-6 max-w-xl text-lg leading-8 text-plum-900/70">Create a storefront, publish ready-to-wear pieces, receive structured custom requests and keep each order organised from quote to delivery.</p>
                            <a href="{{ route('register', ['type' => 'designer']) }}" class="mt-8 inline-flex rounded-full bg-plum-950 px-7 py-3.5 text-sm font-bold text-white transition hover:bg-plum-800">Apply as a designer</a>
                        </div>
                        <div class="relative min-h-80 overflow-hidden bg-plum-900 p-8 sm:p-12 lg:min-h-full">
                            <div class="absolute -right-16 -top-20 size-72 rounded-full border-[3rem] border-clay-500/60"></div>
                            <div class="absolute -bottom-24 left-4 size-72 rounded-full border-[3rem] border-saffron-400/20"></div>
                            <div class="relative flex h-full flex-col justify-end">
                                <x-app-logo-icon class="size-24 text-saffron-400" />
                                <p class="mt-8 font-display text-3xl text-white">Storefront. Studio. Order book.</p>
                                <p class="mt-3 max-w-sm text-sm leading-6 text-white/60">One professional home for the business behind your designs.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-plum-900/10 bg-white px-5 py-12 sm:px-8">
            <div class="mx-auto flex max-w-7xl flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-plum-900 text-saffron-400"><x-app-logo-icon class="size-6" /></span>
                        <span class="font-display text-2xl font-semibold">FashionHub NG</span>
                    </a>
                    <p class="mt-4 max-w-md text-sm leading-6 text-plum-900/60">A trusted marketplace for ready-to-wear and made-to-measure fashion by Nigerian designers.</p>
                </div>
                <div class="flex flex-wrap gap-x-7 gap-y-3 text-sm font-medium">
                    <a href="{{ route('shop') }}">Shop</a>
                    <a href="#custom">Custom orders</a>
                    <a href="#designers">Join as a designer</a>
                    <a href="{{ route('login') }}">Log in</a>
                </div>
            </div>
            <div class="mx-auto mt-10 flex max-w-7xl flex-col gap-2 border-t border-plum-900/10 pt-6 text-xs text-plum-900/45 sm:flex-row sm:justify-between">
                <p>&copy; {{ now()->year }} FashionHub NG. Working brand name pending availability review.</p>
                <p>Photography: Abdullahi Santuraki, Okiki Onipede and Taiye Salawu via Pexels.</p>
            </div>
        </footer>
    </body>
</html>
