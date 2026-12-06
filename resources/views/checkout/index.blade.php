<x-layouts::marketplace title="Checkout">
    <div class="min-h-[60vh] bg-asonex-ivory">
        <div class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
            <header class="designer-page-header mb-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="designer-eyebrow">Cart / Checkout</p>
                        <h1 class="designer-page-title">Checkout</h1>
                    </div>
                    <a href="{{ route('cart.index') }}" class="designer-action-secondary"><flux:icon.arrow-left class="size-4" /> Return to cart</a>
                </div>
            </header>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><p class="font-semibold">Please correct the highlighted checkout details.</p>@error('cart')<p class="mt-1">{{ $message }}</p>@enderror</div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_23rem]">
                @csrf
                <div class="space-y-5">
                    <section class="designer-panel">
                        <div class="border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">1. Contact information</h2></div>
                        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                            <div class="sm:col-span-2"><label for="contact_name" class="designer-label">Full name</label><input id="contact_name" name="contact_name" value="{{ old('contact_name', $user->name) }}" required class="mt-2 designer-input" />@error('contact_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="contact_email" class="designer-label">Email address</label><input id="contact_email" name="contact_email" value="{{ old('contact_email', $user->email) }}" type="email" required class="mt-2 designer-input" />@error('contact_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="contact_phone" class="designer-label">Phone number</label><input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $user->phone) }}" required class="mt-2 designer-input" />@error('contact_phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                        </div>
                    </section>

                    <section class="designer-panel">
                        <div class="border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">2. Delivery or pickup</h2><p class="mt-1 text-sm text-black/60">Choose fulfilment separately for each designer.</p></div>
                        <div class="divide-y divide-asonex-gold/15">
                            @foreach ($designerGroups as $profileId => $groupItems)
                                @php
                                    $profile = $groupItems->first()->variant->product->designerProfile;
                                    $defaultMethod = $profile->delivery_available ? 'local_delivery' : 'pickup';
                                @endphp
                                <div class="px-5 py-5">
                                    <p class="font-semibold text-asonex-charcoal">{{ $profile->brand_name }}</p>
                                    <p class="mt-1 text-sm text-black/60">{{ $groupItems->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $groupItems->sum('quantity')) }}</p>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                        @if ($profile->delivery_available)
                                            <label class="flex cursor-pointer gap-3 rounded-2xl border border-black/15 p-4 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="local_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'local_delivery') class="mt-1 accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /><span><strong class="block text-sm text-asonex-charcoal">Local rider</strong><span class="mt-1 block text-sm text-black/60">Only when the designer confirms your exact town or area</span></span></label>
                                            <label class="flex cursor-pointer gap-3 rounded-2xl border border-black/15 p-4 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="terminal_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'terminal_delivery') class="mt-1 accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /><span><strong class="block text-sm text-asonex-charcoal">Terminal / park waybill</strong><span class="mt-1 block text-sm text-black/60">Collect from an agreed destination terminal</span></span></label>
                                            <label class="flex cursor-pointer gap-3 rounded-2xl border border-black/15 p-4 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="courier_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'courier_delivery') class="mt-1 accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /><span><strong class="block text-sm text-asonex-charcoal">Courier / logistics</strong><span class="mt-1 block text-sm text-black/60">Doorstep or service-point delivery where available</span></span></label>
                                        @endif
                                        @if ($profile->pickup_available)
                                            <label class="flex cursor-pointer gap-3 rounded-2xl border border-black/15 p-4 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="pickup" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'pickup') class="mt-1 accent-asonex-emerald text-asonex-emerald focus:ring-asonex-emerald" /><span><strong class="block text-sm text-asonex-charcoal">Designer pickup</strong><span class="mt-1 block text-sm text-black/60">{{ $profile->pickup_address ?: $profile->city.', '.$profile->state }}</span></span></label>
                                        @endif
                                    </div>
                                    @error("fulfilment_methods.{$profileId}")<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="designer-panel">
                        <div class="border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">3. Destination</h2><p class="mt-1 text-sm text-black/60">Required for rider, terminal and courier quotations. All Nigerian states and the FCT are supported for quote requests.</p></div>
                        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                            <x-address-picker :addresses="$addresses" class="sm:col-span-2" />
                            <div class="sm:col-span-2"><label for="address_line_one" class="designer-label">Street address</label><input id="address_line_one" name="address_line_one" value="{{ old('address_line_one') }}" class="mt-2 designer-input" />@error('address_line_one')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2"><label for="address_line_two" class="designer-label">Apartment, suite or landmark <span class="font-normal text-black/60">(optional)</span></label><input id="address_line_two" name="address_line_two" value="{{ old('address_line_two') }}" class="mt-2 designer-input" /></div>
                            <div><label for="city" class="designer-label">City</label><input id="city" name="city" value="{{ old('city') }}" class="mt-2 designer-input" />@error('city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="state" class="designer-label">State</label><select id="state" name="state" class="mt-2 designer-input"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state->value }}" @selected(old('state') === $state->value)>{{ $state->value }}</option>@endforeach</select>@error('state')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2"><label for="delivery_instructions" class="designer-label">Delivery instructions <span class="font-normal text-black/60">(optional)</span></label><textarea id="delivery_instructions" name="delivery_instructions" rows="3" class="mt-2 designer-input">{{ old('delivery_instructions') }}</textarea></div>
                            <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="save_address" value="1" @checked(old('save_address')) class="size-5 shrink-0 accent-asonex-emerald"> Save this address for next time</label>
                        </div>
                    </section>
                </div>

                <aside class="overflow-hidden designer-panel lg:sticky lg:top-36" x-data="{
                    code: @js(old('coupon_code', '')), coupon: null, error: '', busy: false,
                    async apply() {
                        if (! this.code.trim()) return;
                        this.busy = true; this.error = '';
                        const response = await fetch(@js(route('checkout.coupon')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: JSON.stringify({ coupon_code: this.code }) });
                        const body = await response.json().catch(() => ({}));
                        this.busy = false;
                        if (response.ok) { this.coupon = body; this.code = body.code; } else { this.coupon = null; this.error = body.errors?.coupon_code?.[0] ?? body.message ?? 'This coupon could not be checked.'; }
                    },
                    remove() { this.coupon = null; this.code = ''; this.error = ''; }
                }" x-init="if (code) apply()">
                    <div class="border-b border-asonex-gold/20 px-5 py-4"><h2 class="designer-section-title !text-lg">Order summary</h2></div>
                    <div class="max-h-80 divide-y divide-asonex-gold/15 overflow-y-auto">
                        @foreach ($items as $item)
                            @php
                                $product = $item->variant->product;
                            @endphp
                            <div class="flex gap-3 px-5 py-4">
                                <div class="size-14 shrink-0 overflow-hidden rounded-xl bg-asonex-ivory">@if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->name }}" class="size-full object-cover" />@endif</div>
                                <div class="min-w-0 flex-1"><p class="break-words text-sm font-medium text-asonex-charcoal">{{ $product->name }}</p><p class="mt-1 text-xs text-black/60">{{ $item->variant->size }} · {{ $item->variant->color_name }} · Qty {{ $item->quantity }}</p><p class="mt-1 text-sm font-semibold">₦{{ number_format($item->subtotalMinor() / 100, 2) }}</p></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="space-y-4 border-t border-asonex-gold/20 px-5 py-5 text-sm">
                        <div class="flex justify-between gap-4"><span class="text-black/60">Items subtotal</span><span class="font-semibold">₦{{ number_format($subtotalMinor / 100, 2) }}</span></div>
                        <div class="flex justify-between gap-4"><span class="text-black/60">Delivery</span><span class="text-right text-black/60">Designer quote required unless collecting</span></div>
                        <div class="flex justify-between gap-4"><span class="text-black/60">Platform fee</span><span class="font-semibold">₦{{ number_format($platformFeeMinor / 100, 2) }}</span></div>
                        <div x-show="coupon" x-cloak class="flex justify-between gap-4 text-emerald-800"><span x-text="coupon ? 'Coupon ' + coupon.code : ''"></span><span class="font-semibold" x-text="coupon ? coupon.discount : ''"></span></div>
                        <div class="border-t border-asonex-gold/20 pt-4">
                            <label for="coupon_code" class="designer-label">Coupon code</label>
                            <div class="mt-2 flex gap-2">
                                <input id="coupon_code" name="coupon_code" x-model="code" value="{{ old('coupon_code') }}" maxlength="40" autocomplete="off" class="designer-input min-w-0 flex-1 uppercase" x-on:keydown.enter.prevent="apply()" />
                                <button type="button" x-on:click="code && coupon ? remove() : apply()" x-bind:disabled="busy" class="designer-button-outline shrink-0 !px-4" x-text="coupon ? 'Remove' : 'Apply'">Apply</button>
                            </div>
                            <p x-show="coupon" x-cloak class="mt-2 text-xs font-semibold text-emerald-800" x-text="coupon ? coupon.summary : ''"></p>
                            <p x-show="error" x-cloak role="alert" class="mt-2 text-xs font-semibold text-red-700" x-text="error"></p>
                            @error('coupon_code')<p role="alert" class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="flex items-end justify-between gap-4 border-t border-asonex-gold/20 pt-4"><span class="font-semibold">Total before delivery</span><span class="text-xl font-bold" x-text="coupon ? coupon.total : @js('₦'.number_format(($subtotalMinor + $platformFeeMinor) / 100, 2))">₦{{ number_format(($subtotalMinor + $platformFeeMinor) / 100, 2) }}</span></div>
                        <label class="flex items-start gap-3 text-xs leading-5 text-black/70">
                            <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms')) class="mt-0.5 size-4 shrink-0 rounded border-asonex-gold/50 text-asonex-emerald focus:ring-asonex-emerald">
                            <span>I agree to the <a href="{{ route('policies.terms') }}" target="_blank" class="font-semibold text-asonex-emerald underline">terms</a> and <a href="{{ route('policies.returns') }}" target="_blank" class="font-semibold text-asonex-emerald underline">returns policy</a>, including reporting problems within {{ config('marketplace.report_hours.ready_to_wear') }} hours of delivery ({{ config('marketplace.report_hours.custom') }} hours for custom orders).</span>
                        </label>
                        @error('accept_terms')<p role="alert" class="text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                        <button type="submit" class="w-full designer-button">Continue order</button>
                        <p class="text-center text-xs leading-5 text-black/60">Pickup orders can proceed to payment. For delivery, you will pay only after accepting the designer's route-specific quote.</p>
                    </div>
                </aside>
            </form>
        </div>
    </div>
</x-layouts::marketplace>
