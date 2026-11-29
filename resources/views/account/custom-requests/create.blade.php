@php
    $defaultProfile = $profiles->firstWhere('is_default', true) ?? $profiles->first();
    $measurementMode = old('measurement_mode', $defaultProfile ? 'saved' : 'manual');
    $selectedProfileId = old('measurement_profile_id', $defaultProfile?->id);
    $selectedFulfilment = old('fulfilment_method', $designer->pickup_available ? 'pickup' : 'local_delivery');
    $controlClass = 'block w-full rounded-xl border border-black/15 bg-white px-4 py-3 text-base text-asonex-charcoal shadow-sm outline-none transition placeholder:text-black/35 hover:border-black/25 focus:border-asonex-emerald focus:ring-4 focus:ring-asonex-emerald/10 sm:text-sm';
    $fieldClass = 'mt-2 '.$controlClass;
    $selectClass = $controlClass.' appearance-none pr-11';
    $labelClass = 'block text-sm font-semibold text-asonex-charcoal';
@endphp

<x-layouts::account title="Request a custom piece">
    <div
        x-data="{
            measurementMode: @js($measurementMode),
            measurementProfile: @js((string) $selectedProfileId),
            fulfilment: @js($selectedFulfilment),
            files: [],
            setMeasurementMode(mode) {
                this.measurementMode = mode;
                if (mode === 'manual') this.measurementProfile = '';
            },
            chooseFiles(event) {
                this.files = Array.from(event.target.files).slice(0, 6);
            }
        }"
        class="mx-auto max-w-7xl"
    >
        <a href="{{ route('designers.show', $designer) }}" class="inline-flex items-center gap-2 text-sm font-bold text-asonex-emerald transition hover:text-asonex-wine">
            <flux:icon.arrow-left class="size-4" />
            Back to {{ $designer->brand_name }}
        </a>

        <header class="relative mt-5 overflow-hidden rounded-3xl bg-asonex-emerald px-4 py-7 text-white shadow-xl shadow-asonex-emerald/10 min-[420px]:px-6 sm:rounded-[2rem] sm:px-9 sm:py-10 lg:px-12">
            <div class="absolute -right-24 -top-32 size-80 rounded-full border border-white/10"></div>
            <div class="absolute -bottom-40 right-16 size-80 rounded-full bg-asonex-gold/10 blur-3xl"></div>
            <div class="relative grid gap-8 lg:grid-cols-[1fr_auto] lg:items-end">
                <div class="max-w-3xl">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-asonex-gold text-asonex-charcoal"><flux:icon.scissors class="size-5" /></span>
                        <p class="font-ui text-xs font-bold uppercase tracking-[.2em] text-asonex-gold">Asonex custom atelier</p>
                    </div>
                    <h1 class="mt-5 font-display text-3xl font-semibold leading-tight min-[420px]:text-4xl sm:text-5xl">Create your piece with {{ $designer->brand_name }}</h1>
                    <p class="mt-4 max-w-2xl text-sm leading-7 text-white/70 sm:text-base">Share your idea, measurements and fulfilment preference. The designer will review everything and send an itemised quotation before you pay.</p>
                </div>
                <div class="grid grid-cols-1 gap-2 text-center text-xs min-[360px]:grid-cols-3 sm:gap-3">
                    @foreach([['01', 'Send brief'], ['02', 'Agree quote'], ['03', 'Track making']] as [$number, $step])
                        <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3 backdrop-blur-sm">
                            <span class="block font-bold text-asonex-gold">{{ $number }}</span>
                            <span class="mt-1 block text-white/70">{{ $step }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </header>

        @if($errors->any())
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-red-900" role="alert">
                <div class="flex gap-3">
                    <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
                    <div><p class="font-bold">Please check the highlighted information.</p><p class="mt-1 text-sm text-red-700">{{ $errors->first() }}</p></div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('account.custom-requests.store') }}" enctype="multipart/form-data" class="mt-6 grid items-start gap-5 sm:mt-7 sm:gap-7 lg:grid-cols-[minmax(0,1fr)_19rem] xl:grid-cols-[minmax(0,1fr)_20rem]">
            @csrf
            <input type="hidden" name="designer_profile_id" value="{{ $designer->id }}">

            <div class="space-y-7">
                <section class="overflow-hidden rounded-3xl border border-black/5 bg-white shadow-sm">
                    <div class="flex gap-4 border-b border-black/8 px-5 py-5 sm:px-7">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-asonex-gold/15 text-asonex-wine"><flux:icon.sparkles class="size-5" /></span>
                        <div><p class="font-ui text-xs font-bold uppercase tracking-[.16em] text-asonex-wine">Section 1 of 4</p><h2 class="mt-1 font-display text-2xl font-semibold">Your design brief</h2><p class="mt-1 text-sm text-black/50">Describe the piece clearly enough for an accurate quotation.</p></div>
                    </div>
                    <div class="grid gap-5 p-4 min-[420px]:p-5 sm:grid-cols-2 sm:p-7">
                        <label class="{{ $labelClass }}">Outfit or garment type <span class="text-asonex-wine">*</span>
                            <input name="outfit_type" value="{{ old('outfit_type', request('product')) }}" placeholder="e.g. Three-piece agbada" class="{{ $fieldClass }}" required>
                            @error('outfit_type')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="{{ $labelClass }}">Number of pieces <span class="text-asonex-wine">*</span>
                            <input type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" class="{{ $fieldClass }}" required>
                            <span class="mt-1.5 block text-xs font-normal text-black/40">Use this for matching outfits or group orders.</span>
                        </label>
                        <label class="{{ $labelClass }} sm:col-span-2">Describe the style you want <span class="text-asonex-wine">*</span>
                            <textarea name="description" rows="6" class="{{ $fieldClass }} resize-y" placeholder="Explain the silhouette, neckline, sleeves, embroidery, fit and any details that matter to you." required>{{ old('description') }}</textarea>
                            @error('description')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="{{ $labelClass }}">Occasion
                            <input name="occasion" value="{{ old('occasion') }}" placeholder="Wedding, work, birthday..." class="{{ $fieldClass }}">
                        </label>
                        <label class="{{ $labelClass }}">When do you need it?
                            <input type="date" name="desired_date" min="{{ now()->toDateString() }}" value="{{ old('desired_date') }}" class="{{ $fieldClass }}">
                            <span class="mt-1.5 block text-xs font-normal text-black/40">The designer will confirm whether the date is achievable.</span>
                        </label>
                        <label class="{{ $labelClass }}">Preferred colour
                            <input name="color" value="{{ old('color') }}" placeholder="Emerald, wine, ivory..." class="{{ $fieldClass }}">
                        </label>
                        <label class="{{ $labelClass }}">Who will provide the fabric? <span class="text-asonex-wine">*</span>
                            <span class="relative mt-2 block">
                                <select name="fabric_source" class="{{ $selectClass }}" required>
                                    @foreach($fabricSources as $source)
                                        <option value="{{ $source->value }}" @selected(old('fabric_source') === $source->value)>{{ $source->label() }}</option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-black/40"><flux:icon.chevron-down class="size-4" /></span>
                            </span>
                        </label>
                        <label class="{{ $labelClass }} sm:col-span-2">Fabric preference or details
                            <textarea name="fabric_details" rows="3" class="{{ $fieldClass }}" placeholder="Tell the designer about fabric type, texture, pattern, embellishment or a fabric you already own.">{{ old('fabric_details') }}</textarea>
                        </label>
                        <label class="{{ $labelClass }}">Minimum budget
                            <div class="relative mt-2"><span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm font-bold text-black/40">₦</span><input type="number" name="budget_min" min="0" step="1000" value="{{ old('budget_min') }}" placeholder="80,000" class="{{ $controlClass }} pl-9"></div>
                        </label>
                        <label class="{{ $labelClass }}">Maximum budget
                            <div class="relative mt-2"><span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm font-bold text-black/40">₦</span><input type="number" name="budget_max" min="0" step="1000" value="{{ old('budget_max') }}" placeholder="150,000" class="{{ $controlClass }} pl-9"></div>
                            @error('budget_max')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-black/5 bg-white shadow-sm">
                    <div class="flex gap-4 border-b border-black/8 px-5 py-5 sm:px-7">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-asonex-gold/15 text-asonex-wine"><flux:icon.photo class="size-5" /></span>
                        <div><p class="font-ui text-xs font-bold uppercase tracking-[.16em] text-asonex-wine">Section 2 of 4</p><h2 class="mt-1 font-display text-2xl font-semibold">Style references</h2><p class="mt-1 text-sm text-black/50">Upload images showing the shape, details or mood you have in mind.</p></div>
                    </div>
                    <div class="p-4 min-[420px]:p-5 sm:p-7">
                        <label class="group flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed border-black/15 bg-asonex-ivory/50 px-5 py-9 text-center transition hover:border-asonex-gold hover:bg-asonex-gold/5">
                            <span class="flex size-12 items-center justify-center rounded-full bg-white text-asonex-emerald shadow-sm"><flux:icon.arrow-up-tray class="size-5" /></span>
                            <span class="mt-4 text-sm font-bold">Choose reference images</span>
                            <span class="mt-1 text-xs text-black/45">JPG, PNG or WEBP · up to 6 images · 5 MB each</span>
                            <input type="file" name="reference_images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="chooseFiles($event)">
                        </label>
                        <div x-show="files.length" x-cloak class="mt-4 grid gap-2 min-[540px]:grid-cols-2">
                            <template x-for="(file, index) in files" :key="file.name + index">
                                <div class="flex min-w-0 items-center gap-3 rounded-xl border border-black/10 px-3 py-2.5"><span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-asonex-emerald/10 text-asonex-emerald"><flux:icon.photo class="size-4" /></span><span class="min-w-0 flex-1 truncate text-xs font-semibold" x-text="file.name"></span><span class="text-[.68rem] text-black/35" x-text="`${(file.size / 1024 / 1024).toFixed(1)} MB`"></span></div>
                            </template>
                        </div>
                        @error('reference_images.*')<span class="mt-2 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-black/5 bg-white shadow-sm">
                    <div class="flex gap-4 border-b border-black/8 px-5 py-5 sm:px-7">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-asonex-gold/15 text-asonex-wine"><flux:icon.arrows-pointing-out class="size-5" /></span>
                        <div><p class="font-ui text-xs font-bold uppercase tracking-[.16em] text-asonex-wine">Section 3 of 4</p><h2 class="mt-1 font-display text-2xl font-semibold">Measurements</h2><p class="mt-1 text-sm text-black/50">Use a saved profile or enter measurements for this request.</p></div>
                    </div>
                    <div class="p-4 min-[420px]:p-5 sm:p-7">
                        @if($profiles->isNotEmpty())
                            <div class="grid gap-3 min-[540px]:grid-cols-2">
                                <button type="button" @click="setMeasurementMode('saved')" class="rounded-2xl border p-4 text-left transition" :class="measurementMode === 'saved' ? 'border-asonex-emerald bg-asonex-emerald/5 ring-1 ring-asonex-emerald' : 'border-black/10 hover:border-black/20'">
                                    <span class="flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-full bg-asonex-emerald text-white"><flux:icon.bookmark class="size-4" /></span><span><strong class="block text-sm">Use saved profile</strong><span class="mt-0.5 block text-xs text-black/45">Fast and securely stored</span></span></span>
                                </button>
                                <button type="button" @click="setMeasurementMode('manual')" class="rounded-2xl border p-4 text-left transition" :class="measurementMode === 'manual' ? 'border-asonex-emerald bg-asonex-emerald/5 ring-1 ring-asonex-emerald' : 'border-black/10 hover:border-black/20'">
                                    <span class="flex items-center gap-3"><span class="flex size-9 items-center justify-center rounded-full bg-asonex-charcoal text-white"><flux:icon.pencil-square class="size-4" /></span><span><strong class="block text-sm">Enter manually</strong><span class="mt-0.5 block text-xs text-black/45">For this request only</span></span></span>
                                </button>
                            </div>
                            <input type="hidden" name="measurement_mode" :value="measurementMode">
                            <div x-show="measurementMode === 'saved'" x-cloak class="mt-5 rounded-2xl bg-asonex-ivory p-4 sm:p-5">
                                <label class="{{ $labelClass }}">Measurement profile <span class="text-asonex-wine">*</span>
                                    <span class="relative mt-2 block">
                                        <select name="measurement_profile_id" x-model="measurementProfile" :disabled="measurementMode !== 'saved'" class="{{ $selectClass }}" :required="measurementMode === 'saved'">
                                            <option value="">Choose a profile</option>
                                            @foreach($profiles as $profile)
                                                <option value="{{ $profile->id }}">{{ $profile->name }} · {{ ucfirst($profile->unit) }}{{ $profile->is_default ? ' · Default' : '' }}</option>
                                            @endforeach
                                        </select>
                                        <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-black/40"><flux:icon.chevron-down class="size-4" /></span>
                                    </span>
                                </label>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-black/45"><span>A secure snapshot will be attached to this request.</span><a href="{{ route('account.measurements.index') }}" class="font-bold text-asonex-emerald">Manage profiles</a></div>
                            </div>
                        @else
                            <input type="hidden" name="measurement_mode" value="manual">
                            <div class="rounded-2xl border border-asonex-gold/30 bg-asonex-gold/5 px-4 py-3 text-sm text-black/60">You do not have a saved profile yet. These measurements will be used securely for this request.</div>
                        @endif

                        <div x-show="measurementMode === 'manual'" @if($measurementMode !== 'manual') x-cloak @endif class="mt-5">
                            <div class="grid gap-4 min-[600px]:grid-cols-[14rem_1fr] min-[600px]:items-end">
                                <label class="{{ $labelClass }}">Measurement unit <span class="text-asonex-wine">*</span><span class="relative mt-2 block"><select name="measurement_unit" :disabled="measurementMode !== 'manual'" class="{{ $selectClass }}" :required="measurementMode === 'manual'"><option value="inches" @selected(old('measurement_unit', 'inches') === 'inches')>Inches</option><option value="centimetres" @selected(old('measurement_unit') === 'centimetres')>Centimetres</option></select><span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-black/40"><flux:icon.chevron-down class="size-4" /></span></span></label>
                                <p class="rounded-xl bg-asonex-ivory px-4 py-3 text-xs leading-5 text-black/50">Measure close to the body without pulling the tape too tight. The designer may reconfirm critical measurements.</p>
                            </div>
                            <div class="mt-5 grid grid-cols-1 gap-4 min-[380px]:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                                @foreach([
                                    'chest' => 'Chest / bust', 'waist' => 'Natural waist', 'hips' => 'Hips', 'shoulder' => 'Shoulder',
                                    'neck' => 'Neck', 'sleeve' => 'Sleeve length', 'bicep' => 'Round sleeve / bicep', 'wrist' => 'Wrist',
                                    'top_length' => 'Top length', 'thigh' => 'Thigh', 'knee' => 'Knee', 'inseam' => 'Inseam',
                                    'trouser_waist' => 'Trouser waist', 'trouser_length' => 'Trouser length', 'full_length' => 'Full garment length',
                                ] as $key => $label)
                                    <label class="block text-xs font-semibold text-black/60">{{ $label }}<input type="number" inputmode="decimal" step="0.1" min="0" max="500" name="measurements[{{ $key }}]" value="{{ old('measurements.'.$key) }}" :disabled="measurementMode !== 'manual'" class="{{ $fieldClass }} py-2.5" placeholder="0.0"></label>
                                @endforeach
                            </div>
                            @error('measurements')<span class="mt-2 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-black/5 bg-white shadow-sm">
                    <div class="flex gap-4 border-b border-black/8 px-5 py-5 sm:px-7">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-asonex-gold/15 text-asonex-wine"><flux:icon.map-pin class="size-5" /></span>
                        <div><p class="font-ui text-xs font-bold uppercase tracking-[.16em] text-asonex-wine">Section 4 of 4</p><h2 class="mt-1 font-display text-2xl font-semibold">Contact and fulfilment</h2><p class="mt-1 text-sm text-black/50">Choose how you want to receive the finished piece.</p></div>
                    </div>
                    <div class="space-y-6 p-4 min-[420px]:p-5 sm:p-7">
                        <fieldset><legend class="text-sm font-semibold">Fulfilment method <span class="text-asonex-wine">*</span></legend>
                            <div class="mt-3 grid gap-3 min-[540px]:grid-cols-2">
                                @if($designer->pickup_available)
                                    <label class="cursor-pointer rounded-2xl border p-4 transition" :class="fulfilment === 'pickup' ? 'border-asonex-emerald bg-asonex-emerald/5 ring-1 ring-asonex-emerald' : 'border-black/10'"><input type="radio" name="fulfilment_method" value="pickup" x-model="fulfilment" class="sr-only"><span class="flex gap-3"><flux:icon.building-storefront class="size-5 shrink-0 text-asonex-emerald" /><span><strong class="block text-sm">Designer pickup</strong><span class="mt-1 block text-xs leading-5 text-black/45">Collect from {{ $designer->city }}, {{ $designer->state }} after it is ready.</span></span></span></label>
                                @endif
                                @if($designer->delivery_available)
                                    @foreach([['local_delivery', 'Local rider', 'Best for nearby delivery within the same area.'], ['terminal_delivery', 'Park / terminal waybill', 'Collect from an agreed motor park or terminal.'], ['courier_delivery', 'Courier / logistics', 'Door or office delivery through a logistics company.']] as [$value, $title, $description])
                                        <label class="cursor-pointer rounded-2xl border p-4 transition" :class="fulfilment === '{{ $value }}' ? 'border-asonex-emerald bg-asonex-emerald/5 ring-1 ring-asonex-emerald' : 'border-black/10'"><input type="radio" name="fulfilment_method" value="{{ $value }}" x-model="fulfilment" class="sr-only"><span class="flex gap-3"><flux:icon.truck class="size-5 shrink-0 text-asonex-emerald" /><span><strong class="block text-sm">{{ $title }}</strong><span class="mt-1 block text-xs leading-5 text-black/45">{{ $description }} Fee will be quoted separately.</span></span></span></label>
                                    @endforeach
                                @endif
                            </div>
                        </fieldset>

                        <div class="grid gap-5 border-t border-black/8 pt-6 min-[540px]:grid-cols-2">
                            <label class="{{ $labelClass }}">Contact name <span class="text-asonex-wine">*</span><input name="contact_name" value="{{ old('contact_name', auth()->user()->name) }}" autocomplete="name" class="{{ $fieldClass }}" required></label>
                            <label class="{{ $labelClass }}">Phone number <span class="text-asonex-wine">*</span><input type="tel" name="contact_phone" value="{{ old('contact_phone', auth()->user()->phone) }}" autocomplete="tel" placeholder="+234..." class="{{ $fieldClass }}" required></label>
                            <label class="{{ $labelClass }} sm:col-span-2">Email address <span class="text-asonex-wine">*</span><input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()->email) }}" autocomplete="email" class="{{ $fieldClass }}" required></label>
                        </div>

                        <div x-show="fulfilment !== 'pickup'" x-cloak class="rounded-2xl bg-asonex-ivory p-4 sm:p-5">
                            <div class="flex items-center gap-2"><flux:icon.map-pin class="size-4 text-asonex-wine" /><h3 class="text-sm font-bold">Delivery destination</h3></div>
                            <div class="mt-4 grid gap-4 min-[540px]:grid-cols-2">
                                <label class="{{ $labelClass }} sm:col-span-2">Address line 1 <span class="text-asonex-wine">*</span><input name="address_line_one" value="{{ old('address_line_one') }}" autocomplete="address-line1" :disabled="fulfilment === 'pickup'" :required="fulfilment !== 'pickup'" placeholder="House number and street" class="{{ $fieldClass }}"></label>
                                <label class="{{ $labelClass }} sm:col-span-2">Address line 2<input name="address_line_two" value="{{ old('address_line_two') }}" autocomplete="address-line2" :disabled="fulfilment === 'pickup'" placeholder="Estate, landmark or apartment (optional)" class="{{ $fieldClass }}"></label>
                                <label class="{{ $labelClass }}">City / town <span class="text-asonex-wine">*</span><input name="city" value="{{ old('city') }}" autocomplete="address-level2" :disabled="fulfilment === 'pickup'" :required="fulfilment !== 'pickup'" class="{{ $fieldClass }}"></label>
                                <label class="{{ $labelClass }}">State <span class="text-asonex-wine">*</span><span class="relative mt-2 block"><select name="state" autocomplete="address-level1" :disabled="fulfilment === 'pickup'" :required="fulfilment !== 'pickup'" class="{{ $selectClass }}"><option value="">Choose a state</option>@foreach($states as $state)<option value="{{ $state->value }}" @selected(old('state') === $state->value)>{{ $state->value }}</option>@endforeach</select><span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-black/40"><flux:icon.chevron-down class="size-4" /></span></span></label>
                                <label class="{{ $labelClass }} sm:col-span-2">Delivery instructions<textarea name="delivery_instructions" rows="3" :disabled="fulfilment === 'pickup'" class="{{ $fieldClass }}" placeholder="Preferred terminal, landmark, receiving hours or who the rider should call.">{{ old('delivery_instructions') }}</textarea></label>
                            </div>
                        </div>

                        <label class="{{ $labelClass }}">Final note to the designer<textarea name="customer_note" rows="4" class="{{ $fieldClass }}" placeholder="Add fit preferences, accessibility needs or anything else the designer should know.">{{ old('customer_note') }}</textarea></label>
                    </div>
                </section>
            </div>

            <aside class="space-y-5 lg:sticky lg:top-6">
                <section class="overflow-hidden rounded-3xl border border-black/5 bg-white shadow-sm">
                    <div class="h-24 bg-asonex-emerald">
                        @if($designer->cover_image_path)<img src="{{ asset('storage/'.$designer->cover_image_path) }}" alt="" class="size-full object-cover opacity-70">@endif
                    </div>
                    <div class="px-5 pb-5">
                        <div class="-mt-8 size-16 overflow-hidden rounded-2xl border-4 border-white bg-asonex-ivory shadow-sm">
                            @if($designer->logo_path)<img src="{{ asset('storage/'.$designer->logo_path) }}" alt="{{ $designer->brand_name }}" class="size-full object-cover">@else<span class="flex size-full items-center justify-center font-display text-xl font-bold">{{ str($designer->brand_name)->substr(0, 1) }}</span>@endif
                        </div>
                        <h2 class="mt-3 font-display text-xl font-semibold">{{ $designer->brand_name }}</h2>
                        <p class="mt-1 text-xs text-black/45">{{ $designer->city }}, {{ $designer->state }}</p>
                        <dl class="mt-5 space-y-3 border-t border-black/8 pt-4 text-sm">
                            @if($designer->turnaround_min_days)<div class="flex justify-between gap-4"><dt class="text-black/45">Typical turnaround</dt><dd class="font-semibold">{{ $designer->turnaround_min_days }}–{{ $designer->turnaround_max_days }} days</dd></div>@endif
                            <div class="flex justify-between gap-4"><dt class="text-black/45">Quote payment</dt><dd class="font-semibold">After acceptance</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-black/45">Measurements</dt><dd class="font-semibold text-asonex-emerald">Encrypted</dd></div>
                        </dl>
                    </div>
                </section>

                <section class="rounded-3xl bg-asonex-charcoal p-5 text-white shadow-lg">
                    <div class="flex items-center gap-2 text-asonex-gold"><flux:icon.shield-check class="size-5" /><h2 class="font-ui text-sm font-bold">Before you send</h2></div>
                    <ul class="mt-4 space-y-3 text-xs leading-5 text-white/65">
                        <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-asonex-gold"></span>Your request does not charge you immediately.</li>
                        <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-asonex-gold"></span>You can discuss details and request quote changes.</li>
                        <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-asonex-gold"></span>Production starts only after payment is confirmed.</li>
                    </ul>
                    <button type="submit" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-asonex-gold px-5 py-3.5 font-ui text-sm font-extrabold text-asonex-charcoal transition hover:bg-[#e0be51] focus:outline-none focus:ring-4 focus:ring-asonex-gold/30">
                        Send request <flux:icon.arrow-right class="size-4" />
                    </button>
                    <p class="mt-3 text-center text-[.68rem] text-white/40">You can review the designer’s quote before committing.</p>
                </section>
            </aside>
        </form>
    </div>
</x-layouts::account>
