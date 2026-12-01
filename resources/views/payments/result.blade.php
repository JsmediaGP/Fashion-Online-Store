<x-layouts::marketplace title="Payment status">
    <div class="min-h-[60vh] bg-asonex-ivory px-4 py-12 sm:px-6">
        <div class="mx-auto max-w-lg designer-panel px-6 py-10 text-center sm:px-10">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full {{ $successful ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                @if ($successful)<flux:icon.check class="size-7" />@else<flux:icon.clock class="size-7" />@endif
            </span>
            <h1 class="designer-section-title mt-5">{{ $successful ? 'Payment confirmed' : 'Payment not completed' }}</h1>
            <p class="mt-3 text-base leading-7 text-black/60">{{ $message }}</p>
            <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="designer-button">Sign in to view order</a>
                <a href="{{ route('home') }}" class="designer-button-outline">Continue shopping</a>
            </div>
        </div>
    </div>
</x-layouts::marketplace>
