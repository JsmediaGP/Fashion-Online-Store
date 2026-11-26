<?php

use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Models\DesignerApplication;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Designer application')] class extends Component {
    public string $brand_name = '';
    public string $business_phone = '';
    public string $city = '';
    public string $state = '';
    public int|string $years_experience = 0;
    /** @var array<int, string> */
    public array $categories = [];
    public string $bio = '';
    public string $portfolio_url = '';
    public string $instagram_handle = '';

    /** @var array<int, string> */
    public array $categoryOptions = [
        'Ready-to-wear',
        'Custom orders',
        'Womenswear',
        'Menswear',
        'Bridal',
        'Occasion wear',
        'Traditional wear',
        'Accessories',
    ];

    /** @var array<int, string> */
    public array $stateOptions = [
        'Abia', 'Abuja (FCT)', 'Adamawa', 'Akwa Ibom', 'Anambra', 'Bauchi', 'Bayelsa',
        'Benue', 'Borno', 'Cross River', 'Delta', 'Ebonyi', 'Edo', 'Ekiti', 'Enugu',
        'Gombe', 'Imo', 'Jigawa', 'Kaduna', 'Kano', 'Katsina', 'Kebbi', 'Kogi',
        'Kwara', 'Lagos', 'Nasarawa', 'Niger', 'Ogun', 'Ondo', 'Osun', 'Oyo',
        'Plateau', 'Rivers', 'Sokoto', 'Taraba', 'Yobe', 'Zamfara',
    ];

    public function mount(): void
    {
        $application = $this->application;

        if (! $application || ! $application->status->canBeEdited()) {
            return;
        }

        $this->fill($application->only([
            'brand_name', 'business_phone', 'city', 'state', 'years_experience',
            'categories', 'bio', 'portfolio_url', 'instagram_handle',
        ]));
    }

    #[Computed]
    public function application(): ?DesignerApplication
    {
        return Auth::user()->designerApplication()->first();
    }

    public function submit(SubmitDesignerApplication $submitDesignerApplication): void
    {
        $data = $this->validate([
            'brand_name' => ['required', 'string', 'min:2', 'max:120'],
            'business_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', Rule::in($this->stateOptions)],
            'years_experience' => ['required', 'integer', 'min:0', 'max:80'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required', Rule::in($this->categoryOptions)],
            'bio' => ['required', 'string', 'min:80', 'max:1200'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'instagram_handle' => ['nullable', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._]+$/'],
        ], [
            'categories.required' => 'Select at least one category.',
            'bio.min' => 'Tell us a little more about your work (at least 80 characters).',
            'instagram_handle.regex' => 'Enter an Instagram username such as @fashionhub.',
        ]);

        $submitDesignerApplication->handle(Auth::user(), $data);
        Flux::toast(variant: 'success', text: 'Your application has been submitted for review.');
        $this->redirectRoute('designer.application', navigate: true);
    }
}; ?>

<div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
    @if ($this->application && ! $this->application->status->canBeEdited())
        @php
            $approved = $this->application->status === DesignerApplicationStatus::Approved;
            $rejected = $this->application->status === DesignerApplicationStatus::Rejected;
        @endphp

        <div class="mx-auto max-w-3xl">
            <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white" wire:navigate>Back to dashboard</a>

            <div class="mt-6 overflow-hidden rounded-3xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-200 px-6 py-8 sm:px-10 dark:border-zinc-700">
                    <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $approved ? 'bg-emerald-100 text-emerald-800' : ($rejected ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900') }}">
                        {{ $approved ? 'Approved' : ($rejected ? 'Not approved' : 'Under review') }}
                    </span>
                    <h1 class="mt-5 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $this->application->brand_name }}</h1>
                    <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300">
                        @if ($approved)
                            Your designer account is active. You can now set up your studio and prepare your first collection.
                        @elseif ($rejected)
                            This application was not approved. Review the decision below before contacting support.
                        @else
                            Your application is safely with our review team. We will notify you when a decision is made or if we need more information.
                        @endif
                    </p>
                </div>

                <div class="grid gap-6 px-6 py-8 sm:grid-cols-2 sm:px-10">
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Submitted</p>
                        <p class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $this->application->submitted_at?->format('j M Y, g:i A') }}</p>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-zinc-500">Location</p>
                        <p class="mt-1 font-semibold text-zinc-900 dark:text-white">{{ $this->application->city }}, {{ $this->application->state }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-zinc-500">Categories</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($this->application->categories as $category)
                                <span class="rounded-full bg-zinc-100 px-3 py-1 text-sm text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $category }}</span>
                            @endforeach
                        </div>
                    </div>

                    @if ($this->application->review_notes)
                        <div class="rounded-2xl border border-red-200 bg-red-50 p-5 sm:col-span-2 dark:border-red-900/50 dark:bg-red-950/30">
                            <p class="font-semibold text-red-900 dark:text-red-200">Review note</p>
                            <p class="mt-2 text-sm leading-6 text-red-800 dark:text-red-300">{{ $this->application->review_notes }}</p>
                        </div>
                    @endif

                    @if ($approved)
                        <div class="sm:col-span-2">
                            <flux:button :href="route('designer.studio')" variant="primary" wire:navigate>Open designer studio</flux:button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @else
        <div class="grid gap-10 lg:grid-cols-[0.72fr_1.28fr] lg:gap-14">
            <aside class="lg:sticky lg:top-8 lg:self-start">
                <p class="text-sm font-bold uppercase tracking-[0.16em] text-[#8b5e3c]">Designer onboarding</p>
                <h1 class="mt-4 font-display text-4xl font-semibold leading-tight tracking-tight text-zinc-950 sm:text-5xl dark:text-white">Bring your fashion business online.</h1>
                <p class="mt-5 text-base leading-7 text-zinc-600 dark:text-zinc-300">Tell us about your brand, your experience and the kind of work you create. We review every designer before they can sell.</p>

                <div class="mt-8 space-y-5 border-t border-zinc-200 pt-7 dark:border-zinc-700">
                    <div class="flex gap-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#201c1a] text-sm font-bold text-white">1</span>
                        <div><p class="font-semibold text-zinc-900 dark:text-white">Complete your profile</p><p class="mt-1 text-sm leading-6 text-zinc-500">Business details, categories and portfolio.</p></div>
                    </div>
                    <div class="flex gap-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-sm font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">2</span>
                        <div><p class="font-semibold text-zinc-900 dark:text-white">Application review</p><p class="mt-1 text-sm leading-6 text-zinc-500">Our team checks quality and business information.</p></div>
                    </div>
                    <div class="flex gap-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-zinc-200 text-sm font-bold text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200">3</span>
                        <div><p class="font-semibold text-zinc-900 dark:text-white">Open your studio</p><p class="mt-1 text-sm leading-6 text-zinc-500">Create products and prepare to receive orders.</p></div>
                    </div>
                </div>
            </aside>

            <form wire:submit="submit" class="space-y-8 rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                @if ($this->application?->review_notes)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/50 dark:bg-amber-950/30">
                        <p class="font-semibold text-amber-950 dark:text-amber-200">Changes requested</p>
                        <p class="mt-2 text-sm leading-6 text-amber-900 dark:text-amber-300">{{ $this->application->review_notes }}</p>
                    </div>
                @endif

                <section>
                    <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Business details</h2>
                    <p class="mt-1 text-sm text-zinc-500">Use the information customers should recognise.</p>
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model="brand_name" label="Brand name" placeholder="e.g. Ayo Stitches" required />
                        <flux:input wire:model="business_phone" label="Business phone" placeholder="+234 800 000 0000" required />
                        <flux:input wire:model="city" label="City" placeholder="e.g. Ikeja" required />
                        <flux:select wire:model="state" label="State" placeholder="Select a state" required>
                            @foreach ($stateOptions as $stateOption)
                                <flux:select.option value="{{ $stateOption }}">{{ $stateOption }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="years_experience" label="Years of experience" type="number" min="0" max="80" required />
                        <flux:input wire:model="instagram_handle" label="Instagram username" placeholder="@yourbrand" />
                    </div>
                </section>

                <section class="border-t border-zinc-200 pt-8 dark:border-zinc-700">
                    <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">What do you create?</h2>
                    <p class="mt-1 text-sm text-zinc-500">Select every category that genuinely represents your work.</p>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach ($categoryOptions as $category)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-zinc-200 px-4 py-3 text-sm font-medium text-zinc-700 transition hover:border-zinc-400 has-checked:border-[#70263d] has-checked:bg-[#fbf5f8] has-checked:text-[#5e263f] dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-zinc-500 dark:has-checked:border-rose-700 dark:has-checked:bg-rose-950/30">
                                <input wire:model="categories" type="checkbox" value="{{ $category }}" class="size-4 rounded border-zinc-300 text-[#70263d] focus:ring-[#70263d]" />
                                {{ $category }}
                            </label>
                        @endforeach
                    </div>
                    @error('categories') <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                    @error('categories.*') <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                </section>

                <section class="border-t border-zinc-200 pt-8 dark:border-zinc-700">
                    <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Your work</h2>
                    <div class="mt-6 space-y-5">
                        <flux:textarea wire:model="bio" label="Brand story" description="Describe your aesthetic, customers and how your pieces are made." rows="6" maxlength="1200" required />
                        <flux:input wire:model="portfolio_url" label="Portfolio link" description="A website, lookbook or public folder showing recent work." type="url" placeholder="https://" />
                    </div>
                </section>

                <div class="flex flex-col gap-4 border-t border-zinc-200 pt-7 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-700">
                    <p class="max-w-md text-sm leading-6 text-zinc-500">By submitting, you confirm that these details are accurate and that the work shown belongs to your business.</p>
                    <flux:button type="submit" variant="primary" class="shrink-0" data-test="submit-designer-application">Submit application</flux:button>
                </div>
            </form>
        </div>
    @endif
</div>
