<x-layouts::account title="Request a custom piece">
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('designers.show', $designer) }}" class="text-sm font-semibold text-asonex-emerald">← Back to {{ $designer->brand_name }}</a>
        <header class="mt-5 rounded-3xl bg-asonex-emerald px-6 py-8 text-white sm:px-9">
            <p class="text-xs font-bold uppercase tracking-[.2em] text-asonex-gold">Made to your measurements</p>
            <h1 class="mt-3 font-display text-4xl font-semibold">Tell {{ $designer->brand_name }} what you want</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-white/70">The designer will review your brief and send an itemised quote before you pay.</p>
        </header>

        <form method="POST" action="{{ route('account.custom-requests.store') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf
            <input type="hidden" name="designer_profile_id" value="{{ $designer->id }}">

            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-display text-2xl font-semibold">1. The piece</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Outfit type<input name="outfit_type" value="{{ old('outfit_type', request('product')) }}" placeholder="Agbada, dress, suit..." class="mt-2 w-full rounded-xl border-black/15" required></label>
                    <label class="text-sm font-semibold">Quantity<input type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" class="mt-2 w-full rounded-xl border-black/15" required></label>
                    <label class="text-sm font-semibold sm:col-span-2">Describe the style<textarea name="description" rows="5" class="mt-2 w-full rounded-xl border-black/15" required>{{ old('description') }}</textarea></label>
                    <label class="text-sm font-semibold">Occasion<input name="occasion" value="{{ old('occasion') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">Needed by<input type="date" name="desired_date" value="{{ old('desired_date') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">Preferred colour<input name="color" value="{{ old('color') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">Fabric plan<select name="fabric_source" class="mt-2 w-full rounded-xl border-black/15">@foreach($fabricSources as $source)<option value="{{ $source->value }}" @selected(old('fabric_source') === $source->value)>{{ $source->label() }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold sm:col-span-2">Fabric details<textarea name="fabric_details" rows="3" class="mt-2 w-full rounded-xl border-black/15">{{ old('fabric_details') }}</textarea></label>
                    <label class="text-sm font-semibold">Budget from (₦)<input type="number" name="budget_min" min="0" value="{{ old('budget_min') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">Budget to (₦)<input type="number" name="budget_max" min="0" value="{{ old('budget_max') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold sm:col-span-2">Reference images (up to 6)<input type="file" name="reference_images[]" accept="image/jpeg,image/png,image/webp" multiple class="mt-2 block w-full rounded-xl border border-black/15 p-3 text-sm"></label>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-display text-2xl font-semibold">2. Measurements</h2>
                @if($profiles->isNotEmpty())
                    <label class="mt-5 block text-sm font-semibold">Use a saved profile<select name="measurement_profile_id" class="mt-2 w-full rounded-xl border-black/15"><option value="">Enter measurements below</option>@foreach($profiles as $profile)<option value="{{ $profile->id }}" @selected(old('measurement_profile_id') == $profile->id)>{{ $profile->name }} ({{ $profile->unit }})</option>@endforeach</select></label>
                @endif
                <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <label class="text-sm font-semibold">Unit<select name="measurement_unit" class="mt-2 w-full rounded-xl border-black/15"><option value="inches">Inches</option><option value="centimetres">Centimetres</option></select></label>
                    @foreach(['chest'=>'Chest / bust','waist'=>'Waist','hips'=>'Hips','shoulder'=>'Shoulder','sleeve'=>'Sleeve','neck'=>'Neck','inseam'=>'Inseam','full_length'=>'Full length'] as $key => $label)
                        <label class="text-sm font-medium">{{ $label }}<input type="number" step="0.1" min="0" name="measurements[{{ $key }}]" value="{{ old('measurements.'.$key) }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-display text-2xl font-semibold">3. Fulfilment and contact</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Fulfilment
                        <select name="fulfilment_method" class="mt-2 w-full rounded-xl border-black/15">
                            @if($designer->pickup_available)<option value="pickup">Pick up from designer</option>@endif
                            @if($designer->delivery_available)
                                <option value="local_delivery">Local rider (quoted)</option>
                                <option value="terminal_delivery">Park / terminal waybill (quoted)</option>
                                <option value="courier_delivery">Courier delivery (quoted)</option>
                            @endif
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Name<input name="contact_name" value="{{ old('contact_name', auth()->user()->name) }}" class="mt-2 w-full rounded-xl border-black/15" required></label>
                    <label class="text-sm font-semibold">Email<input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}" class="mt-2 w-full rounded-xl border-black/15" required></label>
                    <label class="text-sm font-semibold">Phone<input name="contact_phone" value="{{ old('contact_phone', auth()->user()->phone) }}" class="mt-2 w-full rounded-xl border-black/15" required></label>
                    <label class="text-sm font-semibold sm:col-span-2">Address<input name="address_line_one" value="{{ old('address_line_one') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">City<input name="city" value="{{ old('city') }}" class="mt-2 w-full rounded-xl border-black/15"></label>
                    <label class="text-sm font-semibold">State<select name="state" class="mt-2 w-full rounded-xl border-black/15"><option value="">Select state</option>@foreach($states as $state)<option value="{{ $state->value }}" @selected(old('state') === $state->value)>{{ $state->value }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold sm:col-span-2">Additional note<textarea name="customer_note" rows="3" class="mt-2 w-full rounded-xl border-black/15">{{ old('customer_note') }}</textarea></label>
                </div>
            </section>

            @if($errors->any())<div class="rounded-xl bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">{{ $errors->first() }}</div>@endif
            <button class="w-full rounded-xl bg-asonex-gold px-6 py-4 text-sm font-extrabold text-asonex-charcoal">Send custom request</button>
        </form>
    </div>
</x-layouts::account>
