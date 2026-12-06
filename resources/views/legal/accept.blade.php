<x-layouts::marketplace title="Agree to continue">
    <div class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6">
        <header class="designer-page-header">
            <p class="designer-eyebrow">One quick step</p>
            <h1 class="designer-page-title">{{ $isUpdate ? 'Our terms have changed' : 'Agree to continue' }}</h1>
            <p class="designer-page-copy">{{ $isUpdate ? 'Please read the updated terms and agree to them to keep using your account.' : 'Before you use your account, please read and agree to how Asonex works.' }}</p>
        </header>

        <form method="POST" action="{{ route('legal.accept.store') }}" class="designer-panel mt-6 space-y-5 p-5 sm:p-8">
            @csrf
            <ul class="space-y-2 text-sm leading-6 text-black/70">
                <li>Asonex holds your payment until your order is delivered, and refunds follow the <a href="{{ route('policies.returns') }}" target="_blank" class="font-semibold text-asonex-emerald underline">returns policy</a>.</li>
                <li>Problems must be reported within {{ config('marketplace.report_hours.ready_to_wear') }} hours of delivery for ready-to-wear and {{ config('marketplace.report_hours.custom') }} hours for custom orders. Faulty items can be reported for up to {{ config('marketplace.hidden_fault_days') }} days.</li>
                <li>Always pay through Asonex. Payments made outside Asonex are not protected.</li>
            </ul>

            @if ($needsTerms)
                <label class="flex items-start gap-3 rounded-xl border border-asonex-gold/30 p-4 text-sm leading-6">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-1 size-4 shrink-0 rounded border-asonex-gold/50 text-asonex-emerald focus:ring-asonex-emerald">
                    <span>I agree to the <a href="{{ route('policies.terms') }}" target="_blank" class="font-semibold text-asonex-emerald underline">terms</a>, <a href="{{ route('policies.returns') }}" target="_blank" class="font-semibold text-asonex-emerald underline">returns policy</a> and <a href="{{ route('policies.privacy') }}" target="_blank" class="font-semibold text-asonex-emerald underline">privacy policy</a>.</span>
                </label>
                @error('terms')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            @endif

            @if ($needsDesignerAgreement)
                <label class="flex items-start gap-3 rounded-xl border border-asonex-gold/30 p-4 text-sm leading-6">
                    <input type="checkbox" name="designer_agreement" value="1" required @checked(old('designer_agreement')) class="mt-1 size-4 shrink-0 rounded border-asonex-gold/50 text-asonex-emerald focus:ring-asonex-emerald">
                    <span>I agree to the <a href="{{ route('policies.designers') }}" target="_blank" class="font-semibold text-asonex-emerald underline">designer agreement</a>, including how payouts, refunds and fees are recovered from my earnings.</span>
                </label>
                @error('designer_agreement')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            @endif

            <button type="submit" class="designer-button w-full">Agree and continue</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">@csrf<button type="submit" class="text-sm font-semibold text-black/60 underline">Log out instead</button></form>
    </div>
</x-layouts::marketplace>
