<x-layouts::marketplace title="Payment status">
    <div class="min-h-[60vh] bg-[#f1f1f2] px-4 py-12 sm:px-6">
        <div class="mx-auto max-w-lg rounded-md bg-white px-6 py-10 text-center shadow-sm sm:px-10">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full {{ $successful ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                @if ($successful)<flux:icon.check class="size-7" />@else<flux:icon.clock class="size-7" />@endif
            </span>
            <h1 class="mt-5 text-2xl font-semibold text-[#1B1B1B]">{{ $successful ? 'Payment confirmed' : 'Payment not completed' }}</h1>
            <p class="mt-3 text-base leading-7 text-black/55">{{ $message }}</p>
            <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="rounded bg-[#0B3D2E] px-5 py-3 text-sm font-bold text-white">Sign in to view order</a>
                <a href="{{ route('home') }}" class="rounded border border-black/15 px-5 py-3 text-sm font-bold text-[#1B1B1B]">Continue shopping</a>
            </div>
        </div>
    </div>
</x-layouts::marketplace>
