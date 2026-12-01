<x-layouts::account title="Measurements">
    <header class="designer-page-header mb-5">
        <p class="designer-eyebrow">Private fit profile</p>
            <h1 class="designer-page-title">Your measurements</h1>
            <p class="designer-page-copy">Save measurements once and share a secure snapshot when requesting a custom piece.</p>
    </header>
    <div class="designer-panel mb-5 overflow-hidden p-2">@include('partials.account-navigation')</div>
    @if(session('status'))<div class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[1fr_1.1fr]">
        <section class="designer-panel p-6"><h2 class="designer-section-title">Add a profile</h2><p class="mt-1 text-sm text-black/60">Use the same unit throughout.</p>
            <form method="POST" action="{{ route('account.measurements.store') }}" class="mt-6 space-y-5">@csrf
                <div class="grid gap-4 sm:grid-cols-2"><label class="designer-label">Profile name<input name="name" value="{{ old('name') }}" placeholder="My regular fit" class="mt-2 designer-input" required></label><label class="designer-label">Unit<select name="unit" class="mt-2 designer-input"><option value="inches">Inches</option><option value="centimetres">Centimetres</option></select></label></div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">@foreach(['chest'=>'Chest / bust','waist'=>'Waist','hips'=>'Hips','shoulder'=>'Shoulder','sleeve'=>'Sleeve','neck'=>'Neck','inseam'=>'Inseam','thigh'=>'Thigh','full_length'=>'Full length'] as $key=>$label)<label class="designer-label">{{ $label }}<input type="number" step="0.1" min="0" name="measurements[{{ $key }}]" value="{{ old('measurements.'.$key) }}" class="mt-1.5 designer-input"></label>@endforeach</div>
                <label class="designer-label">Fit notes<textarea name="notes" rows="3" class="mt-2 designer-input" placeholder="Posture, preferred ease, or anything your designer should know.">{{ old('notes') }}</textarea></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" class="size-5 shrink-0 accent-asonex-emerald"> Make this my default profile</label>
                @if($errors->any())<p class="text-sm font-semibold text-red-700">{{ $errors->first() }}</p>@endif
                <button class="w-full designer-button">Save measurements</button>
            </form>
        </section>
        <section class="space-y-4"><div class="flex items-center justify-between"><h2 class="designer-section-title">Saved profiles</h2><span class="text-sm text-black/60">{{ $profiles->count() }} saved</span></div>
            @forelse($profiles as $profile)<article class="designer-panel p-5"><div class="flex items-start justify-between gap-4"><div><div class="flex items-center gap-2"><h3 class="font-semibold">{{ $profile->name }}</h3>@if($profile->is_default)<span class="rounded-full bg-asonex-gold/15 px-2 py-1 text-xs font-bold text-asonex-wine">Default</span>@endif</div><p class="mt-1 text-xs uppercase tracking-wider text-black/60">{{ $profile->unit }}</p></div><form method="POST" action="{{ route('account.measurements.destroy', $profile) }}">@csrf @method('DELETE')<button class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-asonex-wine">Remove</button></form></div><dl class="mt-5 grid grid-cols-3 gap-3">@foreach($profile->measurements as $key=>$value)@if(filled($value))<div class="rounded-xl bg-asonex-ivory px-3 py-2"><dt class="text-xs capitalize text-black/60">{{ str($key)->replace('_',' ') }}</dt><dd class="mt-1 font-semibold">{{ $value }}</dd></div>@endif @endforeach</dl>@if($profile->notes)<p class="mt-4 text-sm leading-6 text-black/60">{{ $profile->notes }}</p>@endif</article>@empty<div class="rounded-2xl border border-dashed border-black/15 p-10 text-center text-sm text-black/60">No saved measurements yet.</div>@endforelse
        </section>
    </div>
</x-layouts::account>
