<x-layouts::app title="Payout details">
    <div class="designer-page">
        <header class="designer-page-header">
            <a href="{{ route('designer.earnings') }}" class="designer-back-link"><flux:icon.arrow-left class="size-4" /> Earnings</a>
            <h1 class="designer-page-title mt-3">Payout details</h1>
            <p class="designer-page-copy">Choose your bank and enter your account number. We look up the account name with your bank through Paystack.</p>
        </header>

        @if (session('status'))<div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('status') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">{{ $errors->first() }}</div>@endif

        @if ($account)
            <section class="designer-panel flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div><h2 class="designer-section-title !text-xl">{{ $account->bank_name }} {{ $account->maskedNumber() }}</h2><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $account->account_name }}</p>@if ($account->review_note)<p class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $account->review_note }}</p>@endif</div>
                <span class="designer-pill w-fit">{{ $account->status->label() }}</span>
            </section>
        @endif

        <form
            method="POST"
            action="{{ route('designer.payout-account.update') }}"
            class="designer-panel grid gap-5 p-5 sm:grid-cols-2 sm:p-8"
            x-data="{
                bankCode: @js(old('bank_code', '')),
                accountNumber: @js(old('account_number', '')),
                accountName: '',
                nameMatches: true,
                error: '',
                looking: false,
                lookup: null,
                async lookUp() {
                    this.accountName = '';
                    this.nameMatches = true;
                    this.error = '';
                    if (! this.bankCode || ! /^[0-9]{10}$/.test(this.accountNumber)) {
                        return;
                    }
                    const key = this.bankCode + ':' + this.accountNumber;
                    this.lookup = key;
                    this.looking = true;
                    try {
                        const response = await fetch(@js(route('designer.payout-account.resolve')) + '?' + new URLSearchParams({ bank_code: this.bankCode, account_number: this.accountNumber }), { headers: { Accept: 'application/json' } });
                        const body = await response.json().catch(() => ({}));
                        if (this.lookup !== key) {
                            return;
                        }
                        if (response.ok) {
                            this.accountName = body.account_name;
                            this.nameMatches = body.name_matches !== false;
                        } else {
                            this.error = response.status === 429 ? 'Too many tries. Wait a minute and try again.' : (body.errors?.account_number?.[0] ?? body.message ?? 'We could not find this account.');
                        }
                    } catch (exception) {
                        this.error = 'We could not reach the bank. Check your connection and try again.';
                    } finally {
                        if (this.lookup === key) {
                            this.looking = false;
                        }
                    }
                },
            }"
            x-init="lookUp()"
        >
            @csrf @method('PUT')
            <h2 class="designer-section-title sm:col-span-2">{{ $account ? 'Change your details' : 'Add your details' }}</h2>
            @if ($account?->isVerified())<p class="designer-notice sm:col-span-2">New details replace your current account straight away. We email you whenever they change.</p>@endif
            <label class="designer-label">Bank<select name="bank_code" required x-model="bankCode" @change="lookUp()" class="designer-input mt-2"><option value="">Choose your bank</option>@foreach ($banks as $code => $bank)<option value="{{ $code }}" @selected(old('bank_code') === (string) $code)>{{ $bank }}</option>@endforeach</select></label>
            <label class="designer-label">Account number<input name="account_number" x-model="accountNumber" @input="accountNumber = accountNumber.replace(/[^0-9]/g, '').slice(0, 10); lookUp()" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required autocomplete="off" class="designer-input mt-2" placeholder="10 digits"></label>
            <div class="sm:col-span-2" aria-live="polite">
                <p class="designer-label">Account name</p>
                <div class="mt-2 flex min-h-11 items-center gap-2 rounded-xl border border-dashed border-zinc-300 bg-zinc-50 px-3.5 text-sm dark:border-zinc-600 dark:bg-zinc-800/60">
                    <template x-if="looking"><span class="flex items-center gap-2 text-zinc-500 dark:text-zinc-400"><flux:icon.arrow-path class="size-4 animate-spin" /> Checking with your bank…</span></template>
                    <template x-if="! looking && accountName"><span class="flex items-center gap-2 font-semibold text-asonex-emerald dark:text-emerald-300"><flux:icon.check-circle class="size-5" /><span x-text="accountName"></span></span></template>
                    <template x-if="! looking && error"><span class="font-semibold text-red-700 dark:text-red-300" x-text="error"></span></template>
                    <template x-if="! looking && ! accountName && ! error"><span class="text-zinc-500 dark:text-zinc-400">Appears here once you choose a bank and enter 10 digits.</span></template>
                </div>
                <p x-cloak x-show="! looking && accountName && ! nameMatches" class="mt-2 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm font-medium text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                    <flux:icon.exclamation-triangle class="mt-0.5 size-4 shrink-0" />
                    <span>This name does not match your name ({{ $designerName }}) or your business ({{ $brandName }}). You can still save it, but Asonex will check it before sending any payouts.</span>
                </p>
            </div>
            <label class="designer-label">Your Asonex password<input type="password" name="password" required autocomplete="current-password" class="designer-input mt-2"><span class="mt-1 block text-xs font-normal text-zinc-500 dark:text-zinc-400">This keeps anyone else from changing where your money goes.</span></label>
            <div class="flex items-end sm:col-span-2"><button class="designer-button w-fit" :disabled="looking || ! accountName" :class="(looking || ! accountName) && 'opacity-50 cursor-not-allowed'">Save bank details</button></div>
        </form>
    </div>
</x-layouts::app>
