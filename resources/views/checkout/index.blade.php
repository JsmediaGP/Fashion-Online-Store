<x-layouts::marketplace title="Checkout">
    <div class="min-h-[60vh] bg-[#f1f1f2]">
        <div class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8">
            <div class="mb-6 flex items-center justify-between gap-4">
                <div><p class="text-sm text-black/45">Cart / Checkout</p><h1 class="mt-1 text-2xl font-semibold text-[#1B1B1B]">Checkout</h1></div>
                <a href="{{ route('cart.index') }}" class="text-sm font-bold text-[#0B3D2E]">Return to cart</a>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><p class="font-semibold">Please correct the highlighted checkout details.</p>@error('cart')<p class="mt-1">{{ $message }}</p>@enderror</div>
            @endif

            <form method="POST" action="{{ route('checkout.store') }}" class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_23rem]">
                @csrf
                <div class="space-y-5">
                    <section class="rounded-md bg-white shadow-sm">
                        <div class="border-b border-black/10 px-5 py-4"><h2 class="font-semibold text-[#1B1B1B]">1. Contact information</h2></div>
                        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                            <div class="sm:col-span-2"><label for="contact_name" class="text-sm font-semibold text-[#1B1B1B]">Full name</label><input id="contact_name" name="contact_name" value="{{ old('contact_name', $user->name) }}" required class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" />@error('contact_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="contact_email" class="text-sm font-semibold text-[#1B1B1B]">Email address</label><input id="contact_email" name="contact_email" value="{{ old('contact_email', $user->email) }}" type="email" required class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" />@error('contact_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="contact_phone" class="text-sm font-semibold text-[#1B1B1B]">Phone number</label><input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $user->phone) }}" required class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" />@error('contact_phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                        </div>
                    </section>

                    <section class="rounded-md bg-white shadow-sm">
                        <div class="border-b border-black/10 px-5 py-4"><h2 class="font-semibold text-[#1B1B1B]">2. Delivery or pickup</h2><p class="mt-1 text-sm text-black/50">Choose fulfilment separately for each designer.</p></div>
                        <div class="divide-y divide-black/10">
                            @foreach ($designerGroups as $profileId => $groupItems)
                                @php
                                    $profile = $groupItems->first()->variant->product->designerProfile;
                                    $defaultMethod = $profile->delivery_available ? 'local_delivery' : 'pickup';
                                @endphp
                                <div class="px-5 py-5">
                                    <p class="font-semibold text-[#1B1B1B]">{{ $profile->brand_name }}</p>
                                    <p class="mt-1 text-sm text-black/45">{{ $groupItems->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $groupItems->sum('quantity')) }}</p>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                        @if ($profile->delivery_available)
                                            <label class="flex cursor-pointer gap-3 rounded border border-black/15 p-4 has-checked:border-[#0B3D2E] has-checked:bg-[#fcf6f8]"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="local_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'local_delivery') class="mt-1 text-[#0B3D2E] focus:ring-[#0B3D2E]" /><span><strong class="block text-sm text-[#1B1B1B]">Local rider</strong><span class="mt-1 block text-sm text-black/50">Only when the designer confirms your exact town or area</span></span></label>
                                            <label class="flex cursor-pointer gap-3 rounded border border-black/15 p-4 has-checked:border-[#0B3D2E] has-checked:bg-[#fcf6f8]"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="terminal_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'terminal_delivery') class="mt-1 text-[#0B3D2E] focus:ring-[#0B3D2E]" /><span><strong class="block text-sm text-[#1B1B1B]">Terminal / park waybill</strong><span class="mt-1 block text-sm text-black/50">Collect from an agreed destination terminal</span></span></label>
                                            <label class="flex cursor-pointer gap-3 rounded border border-black/15 p-4 has-checked:border-[#0B3D2E] has-checked:bg-[#fcf6f8]"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="courier_delivery" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'courier_delivery') class="mt-1 text-[#0B3D2E] focus:ring-[#0B3D2E]" /><span><strong class="block text-sm text-[#1B1B1B]">Courier / logistics</strong><span class="mt-1 block text-sm text-black/50">Doorstep or service-point delivery where available</span></span></label>
                                        @endif
                                        @if ($profile->pickup_available)
                                            <label class="flex cursor-pointer gap-3 rounded border border-black/15 p-4 has-checked:border-[#0B3D2E] has-checked:bg-[#fcf6f8]"><input type="radio" name="fulfilment_methods[{{ $profileId }}]" value="pickup" @checked(old("fulfilment_methods.{$profileId}", $defaultMethod) === 'pickup') class="mt-1 text-[#0B3D2E] focus:ring-[#0B3D2E]" /><span><strong class="block text-sm text-[#1B1B1B]">Designer pickup</strong><span class="mt-1 block text-sm text-black/50">{{ $profile->pickup_address ?: $profile->city.', '.$profile->state }}</span></span></label>
                                        @endif
                                    </div>
                                    @error("fulfilment_methods.{$profileId}")<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="rounded-md bg-white shadow-sm">
                        <div class="border-b border-black/10 px-5 py-4"><h2 class="font-semibold text-[#1B1B1B]">3. Destination</h2><p class="mt-1 text-sm text-black/50">Required for rider, terminal and courier quotations. All Nigerian states and the FCT are supported for quote requests.</p></div>
                        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                            <div class="sm:col-span-2"><label for="address_line_one" class="text-sm font-semibold text-[#1B1B1B]">Street address</label><input id="address_line_one" name="address_line_one" value="{{ old('address_line_one') }}" class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" />@error('address_line_one')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2"><label for="address_line_two" class="text-sm font-semibold text-[#1B1B1B]">Apartment, suite or landmark <span class="font-normal text-black/40">(optional)</span></label><input id="address_line_two" name="address_line_two" value="{{ old('address_line_two') }}" class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" /></div>
                            <div><label for="city" class="text-sm font-semibold text-[#1B1B1B]">City</label><input id="city" name="city" value="{{ old('city') }}" class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]" />@error('city')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label for="state" class="text-sm font-semibold text-[#1B1B1B]">State</label><select id="state" name="state" class="mt-2 w-full appearance-none rounded border border-black/15 bg-white px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state->value }}" @selected(old('state') === $state->value)>{{ $state->value }}</option>@endforeach</select>@error('state')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                            <div class="sm:col-span-2"><label for="delivery_instructions" class="text-sm font-semibold text-[#1B1B1B]">Delivery instructions <span class="font-normal text-black/40">(optional)</span></label><textarea id="delivery_instructions" name="delivery_instructions" rows="3" class="mt-2 w-full rounded border border-black/15 px-3.5 py-3 text-sm focus:border-[#0B3D2E] focus:ring-[#0B3D2E]">{{ old('delivery_instructions') }}</textarea></div>
                        </div>
                    </section>
                </div>

                <aside class="overflow-hidden rounded-md bg-white shadow-sm lg:sticky lg:top-36">
                    <div class="border-b border-black/10 px-5 py-4"><h2 class="font-semibold uppercase text-[#1B1B1B]">Order summary</h2></div>
                    <div class="max-h-80 divide-y divide-black/10 overflow-y-auto">
                        @foreach ($items as $item)
                            @php
                                $product = $item->variant->product;
                            @endphp
                            <div class="flex gap-3 px-5 py-4">
                                <div class="size-14 shrink-0 overflow-hidden rounded bg-[#eee9e3]">@if ($product->primaryImage)<img src="{{ asset('storage/'.$product->primaryImage->path) }}" alt="{{ $product->name }}" class="size-full object-cover" />@endif</div>
                                <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-[#1B1B1B]">{{ $product->name }}</p><p class="mt-1 text-xs text-black/45">{{ $item->variant->size }} · {{ $item->variant->color_name }} · Qty {{ $item->quantity }}</p><p class="mt-1 text-sm font-semibold">₦{{ number_format($item->subtotalMinor() / 100, 2) }}</p></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="space-y-4 border-t border-black/10 px-5 py-5 text-sm">
                        <div class="flex justify-between gap-4"><span class="text-black/55">Items subtotal</span><span class="font-semibold">₦{{ number_format($subtotalMinor / 100, 2) }}</span></div>
                        <div class="flex justify-between gap-4"><span class="text-black/55">Delivery</span><span class="text-right text-black/45">Designer quote required unless collecting</span></div>
                        <div class="flex items-end justify-between gap-4 border-t border-black/10 pt-4"><span class="font-semibold">Items total</span><span class="text-xl font-bold">₦{{ number_format($subtotalMinor / 100, 2) }}</span></div>
                        <button type="submit" class="w-full rounded bg-[#0B3D2E] px-5 py-3.5 text-sm font-bold uppercase text-white transition hover:bg-[#082F24]">Continue order</button>
                        <p class="text-center text-xs leading-5 text-black/45">Pickup orders can proceed to payment. For delivery, you will pay only after accepting the designer's route-specific quote.</p>
                    </div>
                </aside>
            </form>
        </div>
    </div>
</x-layouts::marketplace>
