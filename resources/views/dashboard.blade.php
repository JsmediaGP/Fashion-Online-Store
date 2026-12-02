@php
    use App\Enums\DesignerApplicationStatus;
    use App\Enums\UserRole;

    $user = auth()->user();
    $application = $user->designerApplication;
    $isDesigner = $user->role === UserRole::Designer;
    $wantsToDesign = $user->onboarding_path === 'designer' || $application || $isDesigner;
    $waiting ??= [];
    $waitingTotal = array_sum($waiting);
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="designer-page">
        <header class="designer-page-header">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="designer-eyebrow">{{ $user->canReviewDesignerApplications() ? 'Marketplace operations' : 'Your account' }}</p>
                    <h1 class="designer-page-title">Welcome back, {{ Str::before($user->name.' ', ' ') }}</h1>
                    <p class="designer-page-copy">{{ match (true) {
                        ! $user->canReviewDesignerApplications() => 'Discover Nigerian fashion and keep track of what matters to you.',
                        $waitingTotal > 0 => number_format($waitingTotal).' '.Str::plural('item', $waitingTotal).' waiting for the team. Start with the highlighted queues.',
                        default => 'Nothing is waiting right now.',
                    } }}</p>
                </div>
                @if (! $wantsToDesign && ! $user->canReviewDesignerApplications())
                    <a href="{{ route('designer.application') }}" class="designer-action-primary" wire:navigate>Become a designer</a>
                @endif
            </div>
        </header>

        @if ($wantsToDesign && ! $isDesigner)
            <section class="designer-panel overflow-hidden">
                <div class="grid lg:grid-cols-[1.35fr_0.65fr]">
                    <div class="p-6 sm:p-8 lg:p-10">
                        @if (! $application)
                            <span class="inline-flex rounded-full bg-asonex-ivory px-3 py-1 text-sm font-semibold text-asonex-wine">Application not started</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-asonex-charcoal sm:text-4xl dark:text-white">Build your designer presence.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Complete your brand profile and submit it for review. Once approved, you will receive a designer studio for products, custom requests and orders.</p>
                            <flux:button :href="route('designer.application')" variant="primary" class="mt-7" wire:navigate>Start designer application</flux:button>
                        @elseif ($application->status === DesignerApplicationStatus::UnderReview)
                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-900">Under review</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-asonex-charcoal sm:text-4xl dark:text-white">We are reviewing {{ $application->brand_name }}.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Your application was submitted on {{ $application->submitted_at?->format('j F Y') }}. We will notify you if we need changes or when your designer account is approved.</p>
                            <flux:button :href="route('designer.application')" variant="filled" class="mt-7" wire:navigate>View application status</flux:button>
                        @elseif ($application->status === DesignerApplicationStatus::RevisionRequested)
                            <span class="inline-flex rounded-full bg-orange-100 px-3 py-1 text-sm font-semibold text-orange-900">Changes requested</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-asonex-charcoal sm:text-4xl dark:text-white">Your application needs an update.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Review the note from our team, update your information and resubmit when ready.</p>
                            <flux:button :href="route('designer.application')" variant="primary" class="mt-7" wire:navigate>Review requested changes</flux:button>
                        @else
                            <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-sm font-semibold text-red-800">Decision available</span>
                            <h2 class="mt-5 font-display text-3xl font-semibold text-asonex-charcoal sm:text-4xl dark:text-white">Review your application decision.</h2>
                            <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">Open your application to see the review note and the next available step.</p>
                            <flux:button :href="route('designer.application')" variant="filled" class="mt-7" wire:navigate>View decision</flux:button>
                        @endif
                    </div>
                    <div class="relative min-h-64 bg-asonex-charcoal p-8 text-white lg:min-h-full">
                        <div class="absolute inset-0 opacity-15" style="background: radial-gradient(circle at 80% 20%, #D4AF37 0, transparent 42%), radial-gradient(circle at 20% 90%, #0B3D2E 0, transparent 44%);"></div>
                        <div class="relative flex h-full flex-col justify-between">
                            <x-app-logo-icon class="size-12 text-asonex-gold" />
                            <div>
                                <p class="font-display text-3xl font-semibold">Designed here.<br />Worn everywhere.</p>
                                <p class="mt-3 text-sm leading-6 text-white/60">A curated marketplace for independent Nigerian fashion.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @elseif ($user->canReviewDesignerApplications())
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ...($user->can('manage-users') ? [['Users', 'Find, suspend and reactivate accounts.', 'users', 'admin.users.index']] : []),
                    ['Orders', 'Look up any order to help a customer or designer.', 'clipboard-document-list', 'admin.orders.index'],
                    ['Custom orders', 'Find late and stuck custom work.', 'scissors', 'admin.custom-orders.index'],
                    ['Messages', 'Reply to messages from the contact page.', 'chat-bubble-left-right', 'admin.support-messages.index'],
                    ...($user->can('view-payments') ? [['Reports', 'Sales, fees, refunds and payouts with downloads.', 'chart-bar', 'admin.reports.index'], ['Coupons', 'Create discounts on the platform fee.', 'ticket', 'admin.coupons.index']] : []),
                    ...($user->can('view-payments') ? [['Payments', 'Check collections, failures and repeated payments.', 'credit-card', 'admin.payments.index']] : []),
                    ...($user->can('manage-payouts') ? [['Payouts', 'Check bank details and approve designer payments.', 'banknotes', 'admin.payouts.index']] : []),
                    ['Products', 'Take down listings that break the rules.', 'shopping-bag', 'admin.products.index'],
                    ['Designer reviews', 'Approve, reject or request changes to applications.', 'clipboard-document-check', 'admin.designer-applications.index'],
                    ['Product categories', 'Control how products are organised and browsed.', 'squares-2x2', 'admin.categories.index'],
                    ['Disputes', 'Decide reported problems and follow refunds.', 'scale', 'issues.index'],
                    ['Cancellations & refunds', 'Decide cancellation requests and record refunds.', 'receipt-refund', 'admin.cancellation-requests.index'],
                    ...($user->can('view-audit-log') ? [['Audit log', 'See who did what, and when.', 'document-magnifying-glass', 'admin.audit-log.index']] : []),
                ] as [$label, $description, $icon, $routeName])
                    @php($waitingCount = $waiting[$routeName] ?? 0)
                    <a href="{{ route($routeName) }}" class="designer-stat-card group">
                        <div class="flex items-start justify-between gap-4">
                            <span class="designer-stat-icon"><flux:icon :name="$icon" class="size-5" /></span>
                            @if ($waitingCount > 0)
                                <span class="rounded-full bg-asonex-wine px-2.5 py-1 text-xs font-bold text-white">{{ number_format($waitingCount) }} waiting</span>
                            @else
                                <flux:icon.arrow-up-right class="size-4 text-zinc-300 transition group-hover:text-asonex-gold" />
                            @endif
                        </div>
                        <h2 class="designer-section-title mt-5 !text-xl">{{ $label }}</h2>
                        <p class="mt-1 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts::app>
