@php
    use App\Enums\DesignerApplicationStatus;
    use App\Enums\UserRole;

    $user = auth()->user();
    $application = $user->designerApplication;
    $isDesigner = $user->role === UserRole::Designer;
    $wantsToDesign = $user->onboarding_path === 'designer' || $application || $isDesigner;
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto w-full max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:py-10">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#6A0D2B]">{{ $isDesigner ? 'Designer account' : 'Your account' }}</p>
                <h1 class="mt-2 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">Welcome, {{ Str::before($user->name, ' ') }}.</h1>
                <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">{{ $isDesigner ? 'Manage your fashion business from one place.' : 'Discover Nigerian fashion and keep track of what matters to you.' }}</p>
            </div>

            @if ($isDesigner)
                <flux:button :href="route('designer.studio')" variant="primary" wire:navigate>Open designer studio</flux:button>
            @elseif (! $wantsToDesign)
                <flux:button :href="route('designer.application')" variant="filled" wire:navigate>Become a designer</flux:button>
            @endif
        </header>

        @if ($wantsToDesign && ! $isDesigner)
            <section class="overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="grid lg:grid-cols-[1.35fr_0.65fr]">
                    <div class="p-6 sm:p-8 lg:p-10">
                        @if (! $application)
                            <span class="inline-flex rounded-full bg-[#f2ece4] px-3 py-1 text-sm font-semibold text-[#675345]">Application not started</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 sm:text-4xl dark:text-white">Build your designer presence.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Complete your brand profile and submit it for review. Once approved, you will receive a designer studio for products, custom requests and orders.</p>
                            <flux:button :href="route('designer.application')" variant="primary" class="mt-7" wire:navigate>Start designer application</flux:button>
                        @elseif ($application->status === DesignerApplicationStatus::UnderReview)
                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-900">Under review</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 sm:text-4xl dark:text-white">We are reviewing {{ $application->brand_name }}.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Your application was submitted on {{ $application->submitted_at?->format('j F Y') }}. We will notify you if we need changes or when your designer account is approved.</p>
                            <flux:button :href="route('designer.application')" variant="filled" class="mt-7" wire:navigate>View application status</flux:button>
                        @elseif ($application->status === DesignerApplicationStatus::RevisionRequested)
                            <span class="inline-flex rounded-full bg-orange-100 px-3 py-1 text-sm font-semibold text-orange-900">Changes requested</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 sm:text-4xl dark:text-white">Your application needs an update.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Review the note from our team, update your information and resubmit when ready.</p>
                            <flux:button :href="route('designer.application')" variant="primary" class="mt-7" wire:navigate>Review requested changes</flux:button>
                        @else
                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-800">Decision available</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-zinc-950 sm:text-4xl dark:text-white">Review your application decision.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Open your application to see the review note and the next available step.</p>
                            <flux:button :href="route('designer.application')" variant="filled" class="mt-7" wire:navigate>View decision</flux:button>
                        @endif
                    </div>
                    <div class="relative min-h-64 bg-[#1B1B1B] p-8 text-white lg:min-h-full">
                        <div class="absolute inset-0 opacity-15" style="background: radial-gradient(circle at 80% 20%, #D4AF37 0, transparent 42%), radial-gradient(circle at 20% 90%, #0B3D2E 0, transparent 44%);"></div>
                        <div class="relative flex h-full flex-col justify-between">
                            <x-app-logo-icon class="size-12 text-[#D4AF37]" />
                            <div>
                                <p class="font-display text-3xl font-semibold">Designed here.<br />Worn everywhere.</p>
                                <p class="mt-3 text-sm leading-6 text-white/60">A curated marketplace for independent Nigerian fashion.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Orders', '0', 'Paid and active orders will appear here.'],
                    ['Saved pieces', '0', 'Keep track of fashion you love.'],
                    ['Measurement profiles', '0', 'Save fit details for future custom orders.'],
                ] as [$label, $value, $description])
                    <section class="rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                        <p class="text-sm font-medium text-zinc-500">{{ $label }}</p>
                        <p class="mt-3 text-3xl font-semibold text-zinc-950 dark:text-white">{{ $value }}</p>
                        <p class="mt-4 text-sm leading-6 text-zinc-500">{{ $description }}</p>
                    </section>
                @endforeach
            </div>
        @endif

        <section class="rounded-3xl border border-zinc-200 bg-[#F7F3E8] p-6 sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Marketplace preview</h2>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Ready-to-wear collections are the next marketplace module.</p>
                </div>
                <span class="w-fit rounded-full border border-zinc-300 px-3 py-1 text-sm font-semibold text-zinc-600 dark:border-zinc-600 dark:text-zinc-300">Coming next</span>
            </div>
        </section>
    </div>
</x-layouts::app>
