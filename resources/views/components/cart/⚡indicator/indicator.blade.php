<div class="contents">

    @if ($context === 'sidebar')
        <flux:sidebar.item icon="shopping-cart" :href="route('cart.index')" :current="request()->routeIs('cart.*')" wire:navigate>
            <span class="flex w-full items-center justify-between gap-3">
                <span>{{ __('Shopping cart') }}</span>
                @if ($this->quantity > 0)
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-asonex-emerald px-1.5 py-0.5 text-xs font-bold text-white">{{ $this->quantity > 99 ? '99+' : $this->quantity }}</span>
                @endif
            </span>
        </flux:sidebar.item>
    @else
        <a href="{{ auth()->check() ? route('cart.index') : route('login') }}" class="relative inline-flex size-11 items-center justify-center rounded-full border border-current/15 transition hover:bg-black/5" aria-label="Shopping cart with {{ $this->quantity }} items" @auth wire:navigate @endauth>
            <flux:icon.shopping-cart class="size-5" />
            @if ($this->quantity > 0)
                <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-asonex-emerald px-1 text-[0.65rem] font-bold leading-5 text-white">{{ $this->quantity > 99 ? '99+' : $this->quantity }}</span>
            @endif
        </a>
    @endif
</div>
