<?php

use App\Models\DesignerProfile;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Business profile')] class extends Component {
    use WithFileUploads;

    public string $brand_name = '';
    public string $bio = '';
    public string $city = '';
    public string $state = '';
    /** @var array<int, string> */
    public array $categories = [];
    public string $business_email = '';
    public string $business_phone = '';
    public string $website_url = '';
    public string $instagram_handle = '';
    public bool $offers_ready_to_wear = true;
    public bool $offers_custom_orders = false;
    public int|string|null $turnaround_min_days = null;
    public int|string|null $turnaround_max_days = null;
    public bool $pickup_available = false;
    public bool $delivery_available = true;
    public string $pickup_address = '';
    public string $return_policy = '';
    public string $alteration_policy = '';
    public $logo = null;
    public $cover_image = null;

    /** @var array<int, string> */
    public array $categoryOptions = [
        'Ready-to-wear', 'Custom orders', 'Womenswear', 'Menswear', 'Bridal',
        'Occasion wear', 'Traditional wear', 'Accessories',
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
        $data = $this->profile->only([
            'brand_name', 'bio', 'city', 'state', 'categories', 'business_email',
            'business_phone', 'website_url', 'instagram_handle', 'offers_ready_to_wear',
            'offers_custom_orders', 'turnaround_min_days', 'turnaround_max_days',
            'pickup_available', 'delivery_available', 'pickup_address', 'return_policy',
            'alteration_policy',
        ]);

        foreach (['business_email', 'business_phone', 'website_url', 'instagram_handle', 'pickup_address', 'return_policy', 'alteration_policy'] as $field) {
            $data[$field] ??= '';
        }

        $this->fill($data);
    }

    #[Computed]
    public function profile(): DesignerProfile
    {
        return Auth::user()->designerProfile()->firstOrFail();
    }

    public function save(): void
    {
        $profile = $this->profile;
        $data = $this->validate([
            'brand_name' => ['required', 'string', 'min:2', 'max:120'],
            'bio' => ['required', 'string', 'min:80', 'max:1500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', Rule::in($this->stateOptions)],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required', Rule::in($this->categoryOptions)],
            'business_email' => ['required', 'email', 'max:255'],
            'business_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]+$/'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'instagram_handle' => ['nullable', 'string', 'max:100', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'offers_ready_to_wear' => ['boolean'],
            'offers_custom_orders' => ['boolean'],
            'turnaround_min_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'turnaround_max_days' => ['nullable', 'integer', 'min:1', 'max:365', 'gte:turnaround_min_days'],
            'pickup_available' => ['boolean'],
            'delivery_available' => ['boolean'],
            'pickup_address' => [Rule::requiredIf($this->pickup_available), 'nullable', 'string', 'max:500'],
            'return_policy' => ['nullable', 'string', 'max:1200'],
            'alteration_policy' => ['nullable', 'string', 'max:1200'],
            'logo' => [Rule::requiredIf(blank($profile->logo_path)), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        if (! $this->offers_ready_to_wear && ! $this->offers_custom_orders) {
            $this->addError('services', 'Select at least one way customers can shop with you.');

            return;
        }

        if (! $this->pickup_available && ! $this->delivery_available) {
            $this->addError('fulfilment', 'Select pickup, delivery, or both.');

            return;
        }

        unset($data['logo'], $data['cover_image']);

        if ($this->logo) {
            $data['logo_path'] = $this->logo->store('designer-profiles/logos', 'public');
        }

        if ($this->cover_image) {
            $data['cover_image_path'] = $this->cover_image->store('designer-profiles/covers', 'public');
        }

        $profile->fill($data)->save();

        if ($profile->isComplete()) {
            $profile->profile_completed_at ??= now();
        } else {
            $profile->forceFill([
                'profile_completed_at' => null,
                'is_published' => false,
                'published_at' => null,
            ]);
        }

        $profile->save();
        $this->logo = null;
        $this->cover_image = null;
        unset($this->profile);

        Flux::toast(variant: 'success', text: 'Business profile saved.');
    }

    public function togglePublished(): void
    {
        $profile = $this->profile;

        if (! $profile->isComplete()) {
            $this->addError('publish', 'Complete and save all required profile details before publishing.');

            return;
        }

        if (! $profile->is_published && ! $profile->hasPayoutDetails()) {
            $this->addError('publish', 'Add your bank details under Earnings before publishing your storefront.');

            return;
        }

        $publishing = ! $profile->is_published;
        $profile->update([
            'is_published' => $publishing,
            'published_at' => $publishing ? now() : null,
        ]);
        unset($this->profile);

        Flux::toast(variant: 'success', text: $publishing ? 'Your storefront is now public.' : 'Your storefront is now hidden.');
    }

    public function logoUrl(): ?string
    {
        if ($this->logo) {
            return $this->logo->temporaryUrl();
        }

        return $this->profile->logo_path ? asset('storage/'.$this->profile->logo_path) : null;
    }

    public function coverImageUrl(): ?string
    {
        if ($this->cover_image) {
            return $this->cover_image->temporaryUrl();
        }

        return $this->profile->cover_image_path ? asset('storage/'.$this->profile->cover_image_path) : null;
    }
}; ?>

<div class="designer-page">
    <header class="designer-page-header">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('designer.studio') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> Designer studio</a>
                <h1 class="designer-page-title">Business profile</h1>
                <p class="designer-page-copy">Control how customers discover and understand your brand.</p>
            </div>
            <div class="flex flex-col gap-3 min-[420px]:flex-row">
                @if ($this->profile->is_published)
                    <a href="{{ route('designers.show', $this->profile) }}" target="_blank" class="designer-action-secondary"><flux:icon.arrow-top-right-on-square class="size-4" /> View storefront</a>
                @endif
                <button wire:click="togglePublished" wire:loading.attr="disabled" wire:target="togglePublished" type="button" class="{{ $this->profile->is_published ? 'designer-action-secondary' : 'designer-action-primary' }}">
                    {{ $this->profile->is_published ? 'Unpublish' : 'Publish storefront' }}
                </button>
            </div>
        </div>
    </header>

    @error('publish') <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ $message }}</div> @enderror

    <form wire:submit="save" class="grid gap-8 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-8">
            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Brand identity</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">The name and imagery customers will see across the marketplace.</p>

                <div class="mt-7 grid gap-6 sm:grid-cols-[9rem_1fr]">
                    <div>
                        <p class="mb-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">Brand logo</p>
                        <label class="flex aspect-square cursor-pointer items-center justify-center overflow-hidden rounded-2xl border border-dashed border-asonex-gold/40 bg-asonex-ivory/50 text-center text-sm text-zinc-500 dark:text-zinc-400 hover:border-asonex-gold dark:border-white/20 dark:bg-white/5">
                            @if ($this->logoUrl())
                                <img src="{{ $this->logoUrl() }}" alt="Logo preview" class="size-full object-cover" />
                            @else
                                <span class="px-3">Upload logo<br><span class="text-xs">PNG, JPG or WebP</span></span>
                            @endif
                            <input wire:model="logo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                        </label>
                        @error('logo') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-semibold text-zinc-800 dark:text-zinc-200">Cover image</p>
                        <label class="flex aspect-[16/7] cursor-pointer items-center justify-center overflow-hidden rounded-2xl border border-dashed border-asonex-gold/40 bg-asonex-ivory/50 text-center text-sm text-zinc-500 dark:text-zinc-400 hover:border-asonex-gold dark:border-white/20 dark:bg-white/5">
                            @if ($this->coverImageUrl())
                                <img src="{{ $this->coverImageUrl() }}" alt="Cover preview" class="size-full object-cover" />
                            @else
                                <span>Upload a landscape brand image<br><span class="text-xs">Recommended 1600 × 700</span></span>
                            @endif
                            <input wire:model="cover_image" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                        </label>
                        @error('cover_image') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-7 space-y-5">
                    <flux:input wire:model="brand_name" label="Business name" required />
                    <flux:textarea wire:model="bio" label="Brand story" description="Describe your aesthetic, process and the customers you design for." rows="6" maxlength="1500" required />
                    <div>
                        <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-200">Categories</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($categoryOptions as $category)
                                <label class="cursor-pointer rounded-full border border-zinc-200 px-4 py-2 text-sm font-medium text-zinc-600 has-checked:border-asonex-emerald has-checked:bg-asonex-ivory has-checked:text-asonex-emerald dark:border-zinc-700 dark:text-zinc-300">
                                    <input wire:model="categories" type="checkbox" value="{{ $category }}" class="sr-only" />{{ $category }}
                                </label>
                            @endforeach
                        </div>
                        @error('categories') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Contact and location</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <flux:input wire:model="business_email" label="Business email" type="email" required />
                    <flux:input wire:model="business_phone" label="Business phone" required />
                    <flux:input wire:model="city" label="City" required />
                    <flux:select wire:model="state" label="State" required>
                        @foreach ($stateOptions as $stateOption)
                            <flux:select.option value="{{ $stateOption }}">{{ $stateOption }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="website_url" label="Website" type="url" placeholder="https://" />
                    <flux:input wire:model="instagram_handle" label="Instagram" placeholder="@yourbrand" />
                </div>
            </section>

            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Services and fulfilment</h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <label class="rounded-2xl border border-asonex-gold/20 p-5 dark:border-white/10">
                        <input wire:model="offers_ready_to_wear" type="checkbox" class="mr-2 size-4 rounded text-asonex-emerald" />
                        <span class="font-semibold text-zinc-900 dark:text-white">Ready-to-wear</span>
                        <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Sell finished pieces in standard sizes.</p>
                    </label>
                    <label class="rounded-2xl border border-asonex-gold/20 p-5 dark:border-white/10">
                        <input wire:model="offers_custom_orders" type="checkbox" class="mr-2 size-4 rounded text-asonex-emerald" />
                        <span class="font-semibold text-zinc-900 dark:text-white">Custom orders</span>
                        <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Accept made-to-measure requests.</p>
                    </label>
                </div>
                @error('services') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                <div class="mt-6 grid gap-5 sm:grid-cols-2">
                    <flux:input wire:model="turnaround_min_days" label="Minimum turnaround (days)" type="number" min="1" />
                    <flux:input wire:model="turnaround_max_days" label="Maximum turnaround (days)" type="number" min="1" />
                </div>

                <div class="mt-7 grid gap-4 sm:grid-cols-2">
                    <label class="rounded-2xl border border-asonex-gold/20 p-5 dark:border-white/10">
                        <input wire:model="delivery_available" type="checkbox" class="mr-2 size-4 rounded text-asonex-emerald" />
                        <span class="font-semibold text-zinc-900 dark:text-white">Home delivery</span>
                    </label>
                    <label class="rounded-2xl border border-asonex-gold/20 p-5 dark:border-white/10">
                        <input wire:model.live="pickup_available" type="checkbox" class="mr-2 size-4 rounded text-asonex-emerald" />
                        <span class="font-semibold text-zinc-900 dark:text-white">Customer pickup</span>
                    </label>
                </div>
                @error('fulfilment') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                @if ($pickup_available)
                    <div class="mt-5"><flux:textarea wire:model="pickup_address" label="Pickup address and instructions" rows="3" required /></div>
                @endif
            </section>

            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Customer policies</h2>
                <div class="mt-6 space-y-5">
                    <flux:textarea wire:model="return_policy" label="Returns policy" rows="4" placeholder="Explain when ready-to-wear items may be returned or exchanged." />
                    <flux:textarea wire:model="alteration_policy" label="Alterations policy" rows="4" placeholder="Explain how fitting adjustments for custom orders are handled." />
                </div>
            </section>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" data-test="save-business-profile">Save business profile</flux:button>
            </div>
        </div>

        <aside class="xl:sticky xl:top-8 xl:self-start">
            <div class="designer-panel overflow-hidden">
                <div class="aspect-[16/8] bg-asonex-charcoal">
                    @if ($this->coverImageUrl())
                        <img src="{{ $this->coverImageUrl() }}" alt="" class="size-full object-cover" />
                    @endif
                </div>
                <div class="p-6">
                    <div class="-mt-14 size-20 overflow-hidden rounded-2xl border-4 border-white bg-asonex-ivory dark:border-zinc-900">
                        @if ($this->logoUrl())
                            <img src="{{ $this->logoUrl() }}" alt="" class="size-full object-cover" />
                        @else
                            <div class="flex size-full items-center justify-center font-display text-2xl font-semibold text-asonex-emerald">{{ str($brand_name)->substr(0, 1)->upper() }}</div>
                        @endif
                    </div>
                    <h3 class="mt-4 designer-section-title">{{ $brand_name ?: 'Your business name' }}</h3>
                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $city ?: 'City' }}, {{ $state ?: 'State' }}</p>
                    <p class="mt-4 line-clamp-4 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $bio ?: 'Your brand story will appear here.' }}</p>
                </div>
            </div>
        </aside>
    </form>
</div>
