@props(['title', 'intro', 'current', 'version' => null])

@php($business = config('marketplace.business'))

<x-layouts::marketplace :title="$title" :description="$intro">
    <div class="mx-auto w-full max-w-5xl px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
        <header class="designer-page-header">
            <p class="designer-eyebrow">Asonex Nigeria</p>
            <h1 class="designer-page-title">{{ $title }}</h1>
            <p class="designer-page-copy">{{ $intro }}</p>
        </header>

        <nav data-scroll-fade class="designer-panel mt-5 flex gap-1 overflow-x-auto p-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Help and policies">
            @foreach (['help' => 'Help', 'returns' => 'Returns and refunds', 'terms' => 'Terms', 'privacy' => 'Privacy', 'designers' => 'Designer agreement'] as $page => $label)
                <a href="{{ route("policies.{$page}") }}" class="designer-filter-pill {{ $current === $page ? 'designer-filter-pill-active' : '' }}" @if ($current === $page) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @unless (app()->isProduction())
            <p class="designer-notice mt-5"><strong>Draft.</strong> A lawyer must check this wording before launch.</p>
        @endunless

        <div class="designer-panel mt-5 space-y-8 px-5 py-7 text-base leading-7 text-black/70 sm:px-8 sm:py-9 [&_a:not([class])]:font-semibold [&_a:not([class])]:text-asonex-emerald [&_a:not([class])]:underline [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-asonex-charcoal [&_li]:mt-1.5 [&_section>p]:mt-2 [&_strong]:text-asonex-charcoal [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:ps-5">
            {{ $slot }}
            <p class="border-t border-asonex-gold/20 pt-5 text-sm">Version {{ $version ?? config('marketplace.policy_version') }}. @if ($business['name'])Asonex is run by {{ $business['name'] }}@if ($business['registration']) ({{ $business['registration'] }})@endif@if ($business['address']), {{ $business['address'] }}@endif. @endif @if (config('marketplace.support_email'))Questions? Email <a href="mailto:{{ config('marketplace.support_email') }}">{{ config('marketplace.support_email') }}</a>.@endif</p>
        </div>
    </div>
</x-layouts::marketplace>
