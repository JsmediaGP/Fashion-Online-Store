<x-layouts::account title="Addresses">
    <header class="designer-page-header mb-5">
        <p class="designer-eyebrow">Faster checkout</p>
        <h1 class="designer-page-title">Your addresses</h1>
        <p class="designer-page-copy">Save where you receive deliveries, then choose one at checkout.</p>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>
    @if (session('status'))<div role="status" class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif

    <div class="grid items-start gap-6 lg:grid-cols-[1fr_1.1fr]">
        <section class="designer-panel p-5 sm:p-6">
            <h2 class="designer-section-title !text-xl">Add an address</h2>
            <form method="POST" action="{{ route('account.addresses.store') }}" class="mt-5">
                @csrf
                @include('account.addresses.form', ['address' => null])
                <button class="designer-button mt-5 w-full">Save address</button>
            </form>
        </section>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-3"><h2 class="designer-section-title !text-xl">Saved addresses</h2><span class="text-sm text-black/60">{{ $addresses->count() }} of {{ \App\Services\AddressBook::MAXIMUM_ADDRESSES }}</span></div>
            @forelse ($addresses as $address)
                <article class="designer-panel p-5">
                    <div class="flex flex-wrap items-center gap-2"><h3 class="min-w-0 max-w-full font-semibold break-words">{{ $address->label }}</h3>@if ($address->is_default)<span class="rounded-full bg-asonex-gold/15 px-2.5 py-1 text-xs font-bold text-asonex-wine">Default</span>@endif</div>
                    <p class="mt-2 text-sm leading-6 text-black/65">{{ $address->contact_name }} · {{ $address->contact_phone }}<br>{{ $address->address_line_one }}@if ($address->address_line_two), {{ $address->address_line_two }}@endif<br>{{ $address->city }}, {{ $address->state }}</p>
                    @if ($address->delivery_instructions)<p class="mt-2 text-sm leading-6 text-black/60">{{ $address->delivery_instructions }}</p>@endif
                    <details class="mt-3 border-t border-asonex-gold/20 pt-1" @if (old('editing') === (string) $address->id) open @endif>
                        <summary class="cursor-pointer text-sm font-bold text-asonex-emerald">Edit address</summary>
                        <form method="POST" action="{{ route('account.addresses.update', $address) }}" class="pt-3">
                            @csrf @method('PUT')
                            @include('account.addresses.form', ['address' => $address])
                            <button class="designer-button mt-5 w-full">Save changes</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">@csrf @method('DELETE')<button class="inline-flex min-h-11 items-center text-sm font-semibold text-asonex-wine">Remove</button></form>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-asonex-gold/40 bg-white p-10 text-center text-sm text-black/60">No saved addresses yet.</div>
            @endforelse
        </section>
    </div>
</x-layouts::account>
