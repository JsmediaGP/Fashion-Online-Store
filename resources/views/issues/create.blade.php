<x-layouts::account title="Report a problem">
    <div class="space-y-5">
        <header class="designer-page-header">
            <a href="{{ route('account.orders.show', $designerOrder->order->order_number) }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> Back to order</a>
            <h1 class="designer-page-title mt-3">Report a problem</h1>
            <p class="designer-page-copy">{{ $designerOrder->designer_brand_name }} · {{ $designerOrder->reference }}. Report by {{ ($isLateReport ? $designerOrder->hiddenFaultDeadline() : $designerOrder->report_window_ends_at)->format('D, j M Y, g:i A') }}.</p>
        </header>

        @if ($isLateReport)<div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">The usual time to report has ended, so you can now only report a faulty or badly made item, such as a seam that split or dye that ran. Add clear photos. Our team checks every late report.</div>@endif

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('account.issues.store', $designerOrder->reference) }}" enctype="multipart/form-data" class="designer-panel space-y-6 p-5 sm:p-8"
            x-data="{ options: @js($options), reason: @js(old('reason', '')), remedy: @js(old('remedy', '')), get selected() { return this.options.find(option => option.value === this.reason) }, choose() { this.remedy = this.selected?.remedies[0]?.value ?? '' } }">
            @csrf
            @if ($designerOrder->items->count() > 1)
                <label class="designer-label">Which item?
                    <select name="order_item_id" class="designer-input mt-2">
                        <option value="">The whole order</option>
                        @foreach ($designerOrder->items as $item)<option value="{{ $item->id }}" @selected((int) old('order_item_id') === $item->id)>{{ $item->product_name }} · {{ $item->size }} · {{ $item->color_name }}</option>@endforeach
                    </select>
                </label>
            @endif

            <fieldset>
                <legend class="designer-label">What went wrong?</legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($options as $option)
                        <label class="flex cursor-pointer gap-3 rounded-2xl border border-black/15 p-4 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory">
                            <input type="radio" name="reason" value="{{ $option['value'] }}" x-model="reason" x-on:change="choose()" class="mt-1 accent-asonex-emerald" required>
                            <span><strong class="block text-sm">{{ $option['label'] }}</strong><span class="mt-1 block text-sm leading-5 text-black/60">{{ $option['explanation'] }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset x-show="selected" x-cloak>
                <legend class="designer-label">What would you like?</legend>
                <div class="mt-3 flex flex-wrap gap-3">
                    <template x-for="option in selected?.remedies ?? []" :key="option.value">
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-black/15 px-4 py-3 text-sm font-semibold has-checked:border-asonex-emerald has-checked:bg-asonex-ivory">
                            <input type="radio" name="remedy" :value="option.value" x-model="remedy" class="accent-asonex-emerald" required> <span x-text="option.label"></span>
                        </label>
                    </template>
                </div>
            </fieldset>

            <label class="designer-label">Describe the problem<textarea name="description" rows="5" minlength="20" maxlength="2000" required class="designer-input mt-2" placeholder="Tell the designer exactly what is wrong.">{{ old('description') }}</textarea></label>
            <label class="designer-label">Photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="designer-input mt-2"><span class="mt-1 block text-xs font-normal text-black/60">Up to 5 photos, 5 MB each. Only you, the designer and Asonex can see them.</span></label>
            <button class="designer-button w-full sm:w-auto">Send report</button>
        </form>
    </div>
</x-layouts::account>
