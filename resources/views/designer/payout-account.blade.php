<x-layouts::app title="Payout details">
    <div class="designer-page">
        <header class="designer-page-header">
            <a href="{{ route('designer.earnings') }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> Earnings</a>
            <h1 class="designer-page-title mt-3">Payout details</h1>
            <p class="designer-page-copy">Your bank account is checked automatically. We confirm your ID before any upfront payment.</p>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>@endif

        @if ($account)
            <section class="designer-panel flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div><h2 class="designer-section-title !text-xl">{{ $account->bank_name }} {{ $account->maskedNumber() }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $account->account_name }}</p>@if ($account->review_note)<p class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $account->review_note }}</p>@endif</div>
                <div class="flex flex-wrap gap-2"><span class="designer-pill w-fit">Bank: {{ $account->status->label() }}</span><span class="designer-pill w-fit">ID: {{ $account->isIdentityVerified() ? 'Verified' : 'Being checked' }}</span></div>
            </section>
        @endif

        <form method="POST" action="{{ route('designer.payout-account.update') }}" enctype="multipart/form-data" class="designer-panel grid gap-5 p-5 sm:grid-cols-2 sm:p-8">
            @csrf @method('PUT')
            <h2 class="designer-section-title sm:col-span-2">{{ $account ? 'Change your details' : 'Add your details' }}</h2>
            @if ($account?->isVerified())<p class="designer-notice sm:col-span-2">Changing these pauses payments until the new details are verified, and your ID is checked again.</p>@endif
            <label class="designer-label">Bank<select name="bank_code" required class="designer-input mt-2"><option value="">Choose your bank</option>@foreach (config('marketplace.banks') as $code => $bank)<option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $bank }}</option>@endforeach</select></label>
            <label class="designer-label">Account number<input name="account_number" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required autocomplete="off" class="designer-input mt-2" placeholder="10 digits"></label>
            <label class="designer-label">Account name<input name="account_name" maxlength="120" value="{{ old('account_name', auth()->user()->name) }}" required class="designer-input mt-2"></label>
            <label class="designer-label">Identity document<select name="identity_document" required class="designer-input mt-2">@foreach (\App\Enums\IdentityDocument::cases() as $document)<option value="{{ $document->value }}" @selected(old('identity_document') === $document->value)>{{ $document->label() }}</option>@endforeach</select></label>
            <label class="designer-label">Upload the document<input type="file" name="document" accept="image/jpeg,image/png,application/pdf" required class="designer-input mt-2"><span class="mt-1 block text-xs font-normal text-zinc-500 dark:text-zinc-400">JPG, PNG or PDF, 5 MB. Stored privately.</span></label>
            <label class="designer-label">Your Asonex password<input type="password" name="password" required autocomplete="current-password" class="designer-input mt-2"></label>
            <button class="designer-button w-fit">Send for checking</button>
        </form>
    </div>
</x-layouts::app>
