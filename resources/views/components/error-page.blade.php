@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <meta name="robots" content="noindex" />
        <title>{{ $title }} - Asonex</title>
        <link rel="icon" href="/images/brand/icon-192.png" type="image/png">
        @vite(['resources/css/app.css'])
    </head>
    <body class="asonex-light min-h-screen bg-asonex-ivory text-asonex-charcoal antialiased">
        <main class="mx-auto flex min-h-dvh w-full max-w-xl flex-col items-center justify-center px-5 py-10 text-center">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5" aria-label="Asonex home">
                <span class="flex size-11 items-center justify-center rounded-xl bg-asonex-emerald text-asonex-gold"><x-app-logo-icon class="size-7" /></span>
                <span class="asonex-wordmark text-2xl">Asonex</span>
            </a>
            <div class="designer-panel mt-8 w-full px-5 py-10 sm:px-10">
                <p class="designer-eyebrow !text-asonex-wine">Error {{ $code }}</p>
                <h1 class="mt-3 font-display text-2xl font-semibold break-words sm:text-4xl">{{ $title }}</h1>
                <p class="mt-3 text-base leading-7 text-black/65">{{ $message }}</p>
                <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ url('/') }}" class="designer-button">Go to the shop</a>
                    {{ $slot }}
                </div>
            </div>
        </main>
    </body>
</html>
