@props(['addresses'])

@if ($addresses->isNotEmpty())
    <label {{ $attributes->merge(['class' => 'designer-label']) }}>Use a saved address
        <select class="designer-input mt-2" x-data x-init="$nextTick(() => { if ($el.dataset.prefill === '1') { $el.value = '{{ $addresses->first()->id }}'; $el.dispatchEvent(new Event('change')); } })" data-prefill="{{ $addresses->first()->is_default && ! session()->hasOldInput() ? '1' : '0' }}"
            x-on:change="
                const address = JSON.parse($el.selectedOptions[0].dataset.address || 'null');
                if (! address) return;
                for (const [field, value] of Object.entries(address)) {
                    const input = $el.form.elements[field];
                    if (input) { input.value = value ?? ''; input.dispatchEvent(new Event('input', { bubbles: true })); }
                }
            ">
            <option value="">Type a new address</option>
            @foreach ($addresses as $address)
                <option value="{{ $address->id }}" data-address="{{ json_encode($address->only(['address_line_one', 'address_line_two', 'city', 'state', 'delivery_instructions'])) }}">{{ $address->label }}: {{ $address->address_line_one }}, {{ $address->city }}</option>
            @endforeach
        </select>
    </label>
@endif
