<x-layouts::marketplace title="Contact us" description="Questions about an order, a designer or selling on Asonex? Send us a message and our team will reply.">
    <div class="mx-auto w-full max-w-5xl px-4 py-7 sm:px-6 lg:px-8 lg:py-10">
        <header class="designer-page-header">
            <p class="designer-eyebrow">Asonex support</p>
            <h1 class="designer-page-title">Contact us</h1>
            <p class="designer-page-copy">Send us a message and we will reply by email.</p>
        </header>

        <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="designer-panel p-5 sm:p-7">
                @if (session('status'))
                    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('status') }}</div>
                @else
                    <form method="POST" action="{{ route('contact.store') }}" class="space-y-5">
                        @csrf
                        <div class="grid gap-5 sm:grid-cols-2">
                            <label class="designer-label">Your name<input name="name" value="{{ old('name', $user?->name) }}" maxlength="120" autocomplete="name" required class="designer-input mt-2"></label>
                            <label class="designer-label">Email for our reply<input type="email" name="email" value="{{ old('email', $user?->email) }}" maxlength="255" autocomplete="email" required class="designer-input mt-2"></label>
                            <label class="designer-label">What is it about?<select name="topic" required class="designer-input mt-2">@foreach ($topics as $topic)<option value="{{ $topic->value }}" @selected(old('topic') === $topic->value)>{{ $topic->label() }}</option>@endforeach</select></label>
                            <label class="designer-label">Order or request reference (optional)<input name="order_reference" value="{{ old('order_reference') }}" maxlength="60" placeholder="e.g. FH-20261201-ABC123" class="designer-input mt-2"></label>
                        </div>
                        <label class="designer-label">Your message<textarea name="message" rows="6" minlength="20" maxlength="3000" required class="designer-input mt-2">{{ old('message') }}</textarea></label>
                        <div class="hidden" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
                        @if ($errors->any())<p role="alert" class="text-sm font-semibold text-red-700">{{ $errors->first() }}</p>@endif
                        <button class="designer-button w-full sm:w-auto">Send message</button>
                    </form>
                @endif
            </section>
            <aside class="designer-panel p-5 text-sm leading-6 text-black/65 sm:p-6">
                <h2 class="designer-section-title !text-lg">Faster answers</h2>
                <ul class="mt-3 space-y-2">
                    <li>Problem with an item? Open the order and choose <strong class="text-asonex-charcoal">Report a problem</strong>.</li>
                    <li>Question about a custom piece? Message the designer on the request.</li>
                    <li>Read the <a href="{{ route('policies.help') }}" class="font-semibold text-asonex-emerald underline">help page</a> and <a href="{{ route('policies.returns') }}" class="font-semibold text-asonex-emerald underline">returns policy</a>.</li>
                </ul>
            </aside>
        </div>
    </div>
</x-layouts::marketplace>
