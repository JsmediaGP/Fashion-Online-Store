@php($isOld = old('editing') === (string) ($address->id ?? 'new'))
@php($value = fn (string $field, ?string $default = null): ?string => $isOld ? old($field) : ($address?->{$field} ?? $default))

<input type="hidden" name="editing" value="{{ $address->id ?? 'new' }}" />
<div class="grid gap-4 sm:grid-cols-2">
    <label class="designer-label sm:col-span-2">Name this address<input name="label" value="{{ $value('label') }}" maxlength="60" placeholder="Home, office or shop" required class="designer-input mt-2"></label>
    <label class="designer-label">Who receives it<input name="contact_name" value="{{ $value('contact_name', $user->name) }}" maxlength="120" autocomplete="name" required class="designer-input mt-2"></label>
    <label class="designer-label">Phone number<input type="tel" name="contact_phone" value="{{ $value('contact_phone', $user->phone) }}" maxlength="30" autocomplete="tel" required class="designer-input mt-2"></label>
    <label class="designer-label sm:col-span-2">Street address<input name="address_line_one" value="{{ $value('address_line_one') }}" maxlength="255" autocomplete="address-line1" required class="designer-input mt-2"></label>
    <label class="designer-label sm:col-span-2">Apartment or landmark (optional)<input name="address_line_two" value="{{ $value('address_line_two') }}" maxlength="255" autocomplete="address-line2" class="designer-input mt-2"></label>
    <label class="designer-label">City<input name="city" value="{{ $value('city') }}" maxlength="100" autocomplete="address-level2" required class="designer-input mt-2"></label>
    <label class="designer-label">State<select name="state" required class="designer-input mt-2"><option value="">Select state</option>@foreach ($states as $state)<option value="{{ $state->value }}" @selected($value('state') === $state->value)>{{ $state->value }}</option>@endforeach</select></label>
    <label class="designer-label sm:col-span-2">Delivery instructions (optional)<textarea name="delivery_instructions" rows="2" maxlength="500" class="designer-input mt-2">{{ $value('delivery_instructions') }}</textarea></label>
</div>
<label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" @checked($isOld ? old('is_default') : $address?->is_default) class="size-5 shrink-0 accent-asonex-emerald"> Use this address by default</label>
@if ($isOld && $errors->any())<p role="alert" class="mt-3 text-sm font-semibold text-red-700">{{ $errors->first() }}</p>@endif
