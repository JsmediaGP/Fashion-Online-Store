<x-layouts::auth :title="__('Log in')">
    <div class="auth-editorial-surface flex flex-col gap-6 [--color-accent:#0B3D2E] [--color-accent-content:#0B3D2E] [--color-accent-foreground:#ffffff]">
        <x-auth-header :title="__('Welcome back')" :description="__('Sign in to continue shopping or managing your fashion business.')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <a href="{{ route('auth.google.redirect') }}" class="flex w-full items-center justify-center gap-3 rounded-xl border border-[#d8d2cb] bg-white px-4 py-3 text-sm font-semibold text-[#1B1B1B] shadow-sm transition hover:border-[#9e938a] hover:bg-[#fdfcfb]">
            <x-google-icon class="size-5" />
            Continue with Google
        </a>

        <div class="flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.14em] text-zinc-600">
            <span class="h-px flex-1 bg-[#ded9d2]"></span>
            Or use email
            <span class="h-px flex-1 bg-[#ded9d2]"></span>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <flux:link class="absolute -top-2.5 !inline-flex min-h-10 items-center text-sm !text-[#0B3D2E] end-0" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                @endif
            </div>

            <!-- Remember Me -->
            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="w-full !rounded-xl" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 text-center text-sm text-[#555555] rtl:space-x-reverse">
            <span>{{ __('New to Asonex?') }}</span>
            <flux:link :href="route('register')" wire:navigate>{{ __('Create an account') }}</flux:link>
        </div>

        <div class="border-t border-[#ded9d2] pt-5 text-center text-sm text-[#555555]">
            Are you a fashion designer?
            <a href="{{ route('register', ['type' => 'designer']) }}" class="font-semibold text-[#0B3D2E] underline decoration-[#D4AF37] underline-offset-4">Apply to sell</a>
        </div>
    </div>
</x-layouts::auth>
