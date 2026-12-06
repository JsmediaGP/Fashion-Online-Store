@php($isDesigner = request()->query('type') === 'designer')

<x-layouts::auth :title="$isDesigner ? __('Join as a designer') : __('Create your account')">
    <div class="auth-editorial-surface flex flex-col gap-6 [--color-accent:#0B3D2E] [--color-accent-content:#0B3D2E] [--color-accent-foreground:#ffffff]">
        <div class="grid grid-cols-2 rounded-xl border border-[#ded9d2] bg-[#eeebe6] p-1 text-sm font-semibold">
            <a href="{{ route('register') }}" class="rounded-lg px-3 py-2.5 text-center transition {{ $isDesigner ? 'text-[#555555] hover:text-[#1B1B1B]' : 'bg-[#0B3D2E] text-white shadow-sm' }}">Shop fashion</a>
            <a href="{{ route('register', ['type' => 'designer']) }}" class="rounded-lg px-3 py-2.5 text-center transition {{ $isDesigner ? 'bg-[#0B3D2E] text-white shadow-sm' : 'text-[#555555] hover:text-[#1B1B1B]' }}">Sell as a designer</a>
        </div>

        <x-auth-header
            :title="$isDesigner ? __('Build your designer presence') : __('Find fashion made for you')"
            :description="$isDesigner ? __('Create your account first. We will guide you through the designer verification application next.') : __('Join to shop ready-to-wear pieces, save measurements and commission designers.')"
        />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        @unless ($isDesigner)
            <a href="{{ route('auth.google.redirect') }}" class="flex w-full items-center justify-center gap-3 rounded-xl border border-[#d8d2cb] bg-white px-4 py-3 text-sm font-semibold text-[#1B1B1B] shadow-sm transition hover:border-[#9e938a] hover:bg-[#fdfcfb]">
                <x-google-icon class="size-5" />
                Sign up with Google
            </a>

            <div class="flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.14em] text-zinc-600">
                <span class="h-px flex-1 bg-[#ded9d2]"></span>
                Or use email
                <span class="h-px flex-1 bg-[#ded9d2]"></span>
            </div>
        @endunless

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            <input type="hidden" name="onboarding_path" value="{{ $isDesigner ? 'designer' : 'customer' }}" />
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div>
                <label class="flex items-start gap-3 text-sm leading-6 text-[#555555]">
                    <input type="checkbox" name="terms" value="1" required @checked(old('terms')) class="mt-1 size-4 shrink-0 rounded border-asonex-gold/50 text-asonex-emerald focus:ring-asonex-emerald">
                    <span>I agree to the <a href="{{ route('policies.terms') }}" target="_blank" class="font-semibold text-asonex-emerald underline">terms</a>, <a href="{{ route('policies.returns') }}" target="_blank" class="font-semibold text-asonex-emerald underline">returns policy</a> and <a href="{{ route('policies.privacy') }}" target="_blank" class="font-semibold text-asonex-emerald underline">privacy policy</a>.@if ($isDesigner) As a designer, I will also be asked to accept the <a href="{{ route('policies.designers') }}" target="_blank" class="font-semibold text-asonex-emerald underline">designer agreement</a> when I apply.@endif</span>
                </label>
                @error('terms')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full !rounded-xl" data-test="register-user-button">
                    {{ $isDesigner ? __('Continue to designer application') : __('Create customer account') }}
                </flux:button>
            </div>
        </form>

        @if ($isDesigner)
            <p class="rounded-xl border border-asonex-gold/30 bg-asonex-gold/10 px-4 py-3 text-sm leading-6 text-asonex-charcoal">Designer accounts are reviewed before products or custom services can be published. Creating an account does not guarantee approval.</p>
        @endif

        <div class="space-x-1 text-center text-sm text-[#555555] rtl:space-x-reverse">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
