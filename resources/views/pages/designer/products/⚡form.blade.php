<?php

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Product editor')] class extends Component {
    use WithFileUploads;

    public ?Product $product = null;
    public string $name = '';
    public int|string|null $category_id = null;
    public string $type = 'ready_to_wear';
    public string $description = '';
    public string $price = '';
    public string $materials = '';
    public string $care_instructions = '';
    public int|string|null $production_days = null;
    public array $images = [];
    public array $variants = [];

    public array $sizeOptions = ['One Size', 'XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'];

    public function mount(?Product $product = null): void
    {
        if (! $product?->exists) {
            $this->addVariant();

            return;
        }

        abort_unless($product->designer_profile_id === Auth::user()->designerProfile->id, 403);
        abort_unless($product->status->canBeEdited(), 422, 'This product cannot be edited while it is being reviewed.');

        $this->product = $product->load(['images', 'variants']);
        $this->name = $product->name;
        $this->category_id = $product->category_id;
        $this->type = $product->type->value;
        $this->description = $product->description;
        $this->price = number_format($product->price_minor / 100, 2, '.', '');
        $this->materials = $product->materials ?? '';
        $this->care_instructions = $product->care_instructions ?? '';
        $this->production_days = $product->production_days;
        $this->variants = $product->variants->map(fn ($variant): array => [
            'id' => $variant->id,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'color_hex' => $variant->color_hex ?? '#201c1a',
            'sku' => $variant->sku,
            'price' => $variant->price_minor ? number_format($variant->price_minor / 100, 2, '.', '') : '',
            'stock_quantity' => $variant->stock_quantity,
            'low_stock_threshold' => $variant->low_stock_threshold,
            'weight_grams' => $variant->weight_grams ?? '',
        ])->all();

        if ($this->type === ProductType::ReadyToWear->value && $this->variants === []) {
            $this->addVariant();
        }
    }

    public function addVariant(): void
    {
        $this->variants[] = [
            'id' => null,
            'size' => '',
            'color_name' => '',
            'color_hex' => '#201c1a',
            'sku' => '',
            'price' => '',
            'stock_quantity' => 0,
            'low_stock_threshold' => 2,
            'weight_grams' => '',
        ];
    }

    public function removeVariant(int $index): void
    {
        if (array_key_exists($index, $this->variants)) {
            array_splice($this->variants, $index, 1);
        }
    }

    public function updatedType(string $type): void
    {
        if ($type === ProductType::ReadyToWear->value && $this->variants === []) {
            $this->addVariant();
        }
    }

    public function updatedImages(): void
    {
        if ($this->images === []) {
            return;
        }

        $this->validatePendingImages();
        $this->ensureImageLimit();

        if (! $this->product) {
            return;
        }

        $this->storePendingImages($this->product);
        $this->images = [];
        $this->product->load('images');

        Flux::toast(variant: 'success', text: 'Product images uploaded and saved.');
    }

    public function saveDraft(): void
    {
        $this->persist(false);
    }

    public function publish(): void
    {
        $this->persist(true);
    }

    public function removeImage(int $imageId): void
    {
        abort_unless($this->product, 404);
        $image = $this->product->images()->findOrFail($imageId);
        Storage::disk('public')->delete($image->path);
        $image->delete();

        $first = $this->product->images()->orderBy('sort_order')->first();
        if ($first && ! $this->product->images()->where('is_primary', true)->exists()) {
            $first->update(['is_primary' => true]);
        }

        $this->product->load('images');
        Flux::toast(variant: 'success', text: 'Image removed.');
    }

    public function removePendingImage(int $index): void
    {
        if (array_key_exists($index, $this->images)) {
            array_splice($this->images, $index, 1);
        }
    }

    public function categories()
    {
        return Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    private function persist(bool $publish): void
    {
        $this->price = str_replace([',', ' '], '', $this->price);
        foreach ($this->variants as $index => $variant) {
            $this->variants[$index]['price'] = str_replace([',', ' '], '', (string) ($variant['price'] ?? ''));
        }

        $data = $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'type' => ['required', Rule::enum(ProductType::class)],
            'description' => ['required', 'string', 'min:80', 'max:3000'],
            'price' => ['required', 'numeric', 'min:100', 'max:999999999.99'],
            'materials' => ['nullable', 'string', 'max:500'],
            'care_instructions' => ['nullable', 'string', 'max:1000'],
            'production_days' => [Rule::requiredIf($this->type === ProductType::MadeToOrder->value), 'nullable', 'integer', 'min:1', 'max:365'],
            'images' => ['array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variants' => ['array', 'max:100'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.size' => [Rule::requiredIf($publish && $this->type === ProductType::ReadyToWear->value), 'nullable', Rule::in($this->sizeOptions)],
            'variants.*.color_name' => [Rule::requiredIf($publish && $this->type === ProductType::ReadyToWear->value), 'nullable', 'string', 'max:60'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.sku' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'variants.*.price' => ['nullable', 'numeric', 'min:100', 'max:999999999.99'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0', 'max:9999999'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:9999999'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $data['variants'] = array_values(array_filter(
            $data['variants'],
            fn (array $variant): bool => filled($variant['size'] ?? null) && filled($variant['color_name'] ?? null),
        ));

        $this->validateVariants($data['variants'], $publish);

        $this->ensureImageLimit();

        $existingImageCount = $this->product?->images()->count() ?? 0;
        if ($publish && $existingImageCount + count($this->images) === 0) {
            throw ValidationException::withMessages(['images' => 'Add at least one product image before publishing.']);
        }

        $product = DB::transaction(function () use ($data, $publish): Product {
            $product = $this->product ?? new Product([
                'designer_profile_id' => Auth::user()->designerProfile->id,
                'currency' => 'NGN',
                'status' => ProductStatus::Draft,
            ]);

            $product->fill([
                'category_id' => $data['category_id'],
                'type' => $data['type'],
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name'], $product->id),
                'description' => $data['description'],
                'price_minor' => (int) round(((float) $data['price']) * 100),
                'materials' => $data['materials'] ?: null,
                'care_instructions' => $data['care_instructions'] ?: null,
                'production_days' => $data['production_days'] ?: null,
                'status' => $publish ? ProductStatus::Published : ProductStatus::Draft,
                'published_at' => $publish ? now() : null,
            ])->save();

            $this->storePendingImages($product);

            if ($product->type === ProductType::ReadyToWear) {
                $retainedVariantIds = [];

                foreach ($data['variants'] as $variantData) {
                    $variant = filled($variantData['id'] ?? null)
                        ? $product->variants()->findOrFail($variantData['id'])
                        : $product->variants()->make();

                    $variant->fill([
                        'size' => $variantData['size'],
                        'color_name' => trim($variantData['color_name']),
                        'color_hex' => $variantData['color_hex'] ?: null,
                        'sku' => filled($variantData['sku'] ?? null)
                            ? Str::upper($variantData['sku'])
                            : $this->uniqueSku($product, $variantData['size'], $variantData['color_name'], $variant->id),
                        'price_minor' => filled($variantData['price'] ?? null) ? (int) round(((float) $variantData['price']) * 100) : null,
                        'stock_quantity' => $variantData['stock_quantity'],
                        'low_stock_threshold' => $variantData['low_stock_threshold'],
                        'weight_grams' => $variantData['weight_grams'] ?: null,
                        'is_active' => true,
                    ])->save();

                    $retainedVariantIds[] = $variant->id;
                }

                $product->variants()->whereNotIn('id', $retainedVariantIds)->delete();
            } else {
                $product->variants()->delete();
            }

            if ($publish) {
                AuditLog::create([
                    'actor_id' => Auth::id(),
                    'event' => 'product.published',
                    'auditable_type' => $product->getMorphClass(),
                    'auditable_id' => $product->id,
                    'ip_address' => request()->ip(),
                ]);
            }

            return $product;
        });

        $this->product = $product->load(['images', 'variants']);
        $this->images = [];
        Flux::toast(variant: 'success', text: $publish ? 'Product published to your storefront.' : 'Draft saved.');

        $this->redirectRoute('designer.products.index', navigate: true);
    }

    private function validatePendingImages(): void
    {
        $this->validate([
            'images' => ['array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    private function ensureImageLimit(): void
    {
        $existingImageCount = $this->product?->images()->count() ?? 0;

        if ($existingImageCount + count($this->images) > 6) {
            throw ValidationException::withMessages(['images' => 'A product can have up to six images.']);
        }
    }

    private function storePendingImages(Product $product): void
    {
        $nextOrder = (int) $product->images()->max('sort_order') + 1;

        foreach ($this->images as $index => $image) {
            $path = $image->store('products/'.$product->id, 'public');
            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $nextOrder + $index,
                'is_primary' => ! $product->images()->exists(),
            ]);
        }
    }

    private function validateVariants(array $variants, bool $publish): void
    {
        if ($this->type !== ProductType::ReadyToWear->value) {
            return;
        }

        if ($publish && $variants === []) {
            throw ValidationException::withMessages(['variants' => 'Add at least one size and colour option before publishing.']);
        }

        if ($publish && collect($variants)->sum(fn (array $variant): int => (int) $variant['stock_quantity']) < 1) {
            throw ValidationException::withMessages(['variants' => 'Add stock to at least one variant before publishing.']);
        }

        $combinations = [];
        $skus = [];

        foreach ($variants as $index => $variant) {
            $combination = Str::lower(trim((string) $variant['size']).'|'.trim((string) $variant['color_name']));
            if (in_array($combination, $combinations, true)) {
                throw ValidationException::withMessages(["variants.{$index}.color_name" => 'This size and colour combination is already listed.']);
            }
            $combinations[] = $combination;

            $sku = Str::upper(trim((string) ($variant['sku'] ?? '')));
            if ($sku === '') {
                continue;
            }

            if (in_array($sku, $skus, true)) {
                throw ValidationException::withMessages(["variants.{$index}.sku" => 'Each SKU must be unique.']);
            }

            $exists = \App\Models\ProductVariant::query()
                ->where('sku', $sku)
                ->when($variant['id'] ?? null, fn ($query, $id) => $query->whereKeyNot($id))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(["variants.{$index}.sku" => 'This SKU is already in use.']);
            }

            $skus[] = $sku;
        }
    }

    private function uniqueSku(Product $product, string $size, string $color, ?int $exceptId): string
    {
        $base = Str::upper(Str::slug(Str::limit($product->slug, 18, '').'-'.$size.'-'.$color));
        $sku = $base;
        $suffix = 2;

        while (\App\Models\ProductVariant::query()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->where('sku', $sku)->exists()) {
            $sku = $base.'-'.$suffix++;
        }

        return $sku;
    }

    private function uniqueSlug(string $name, ?int $exceptId): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}; ?>

<div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:py-10">
    <div class="mb-8">
        <a href="{{ route('designer.products.index') }}" class="text-sm font-semibold text-zinc-500 hover:text-zinc-950 dark:hover:text-white" wire:navigate>Products</a>
        <h1 class="mt-3 font-display text-4xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $product ? 'Edit product' : 'Add a product' }}</h1>
        <p class="mt-2 text-base text-zinc-600 dark:text-zinc-300">Create a clear, compelling listing for your public storefront.</p>
    </div>

    <form
        class="grid gap-8 lg:grid-cols-[1fr_20rem]"
        x-data="{ uploadingImages: false, imageUploadFailed: false }"
        x-on:livewire-upload-start="uploadingImages = true; imageUploadFailed = false"
        x-on:livewire-upload-finish="uploadingImages = false"
        x-on:livewire-upload-error="uploadingImages = false; imageUploadFailed = true"
        x-on:livewire-upload-cancel="uploadingImages = false"
    >
        <div class="space-y-8">
            <section class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Product details</h2>
                <div class="mt-6 space-y-5">
                    <flux:input wire:model="name" label="Product name" placeholder="e.g. Adire wrap dress" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:select wire:model="category_id" label="Category" placeholder="Select a category" required>
                            @foreach ($this->categories() as $category)<flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>@endforeach
                        </flux:select>
                        <flux:select wire:model.live="type" label="Product type" required>
                            @foreach (ProductType::cases() as $productType)<flux:select.option value="{{ $productType->value }}">{{ $productType->label() }}</flux:select.option>@endforeach
                        </flux:select>
                    </div>
                    <flux:textarea wire:model="description" label="Description" description="Explain the fit, silhouette, important details and what makes the piece distinctive." rows="7" maxlength="3000" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model="price" label="Price" prefix="₦" inputmode="decimal" placeholder="25000.00" required />
                        @if ($type === ProductType::MadeToOrder->value)<flux:input wire:model="production_days" label="Production time (days)" type="number" min="1" max="365" required />@endif
                    </div>
                    <flux:input wire:model="materials" label="Materials" placeholder="e.g. Cotton adire, lined bodice" />
                    <flux:textarea wire:model="care_instructions" label="Care instructions" rows="3" />
                </div>
            </section>

            @if ($type === ProductType::ReadyToWear->value)
                <section class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Sizes, colours and stock</h2>
                            <p class="mt-1 text-sm leading-6 text-zinc-500">Each size-and-colour combination is a separate sellable item with its own inventory.</p>
                        </div>
                        <flux:button wire:click="addVariant" type="button" variant="filled" size="sm">Add variant</flux:button>
                    </div>

                    <div class="mt-7 space-y-4">
                        @forelse ($variants as $index => $variant)
                            <div wire:key="variant-{{ $variant['id'] ?? 'new-'.$index }}" class="rounded-2xl border border-zinc-200 p-5 dark:border-zinc-700">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-8 items-center justify-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $index + 1 }}</span>
                                        <p class="font-semibold text-zinc-900 dark:text-white">{{ filled($variant['size']) || filled($variant['color_name']) ? trim(($variant['size'] ?: 'Size').' · '.($variant['color_name'] ?: 'Colour')) : 'New variant' }}</p>
                                    </div>
                                    <button wire:click="removeVariant({{ $index }})" type="button" class="text-sm font-semibold text-red-600 hover:text-red-800">Remove</button>
                                </div>

                                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                    <flux:select wire:model="variants.{{ $index }}.size" label="Size" placeholder="Select size" required>
                                        @foreach ($sizeOptions as $sizeOption)<flux:select.option value="{{ $sizeOption }}">{{ $sizeOption }}</flux:select.option>@endforeach
                                    </flux:select>
                                    <flux:input wire:model="variants.{{ $index }}.color_name" label="Colour name" placeholder="e.g. Indigo" required />
                                    <div>
                                        <label for="variant-colour-{{ $index }}" class="block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Colour swatch</label>
                                        <div class="mt-2 flex h-10 items-center gap-3 rounded-lg border border-zinc-200 bg-white px-3 dark:border-zinc-700 dark:bg-zinc-800">
                                            <input id="variant-colour-{{ $index }}" wire:model="variants.{{ $index }}.color_hex" type="color" class="size-7 cursor-pointer rounded border-0 bg-transparent p-0" />
                                            <span class="text-sm text-zinc-500">{{ $variant['color_hex'] ?: 'No colour' }}</span>
                                        </div>
                                        @error("variants.$index.color_hex") <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                    <flux:input wire:model="variants.{{ $index }}.stock_quantity" label="Stock quantity" type="number" min="0" required />
                                    <flux:input wire:model="variants.{{ $index }}.low_stock_threshold" label="Low-stock alert at" type="number" min="0" required />
                                    <flux:input wire:model="variants.{{ $index }}.weight_grams" label="Weight" suffix="g" type="number" min="1" placeholder="Optional" />
                                    <flux:input wire:model="variants.{{ $index }}.sku" label="SKU" description="Leave blank to generate automatically." placeholder="Optional" />
                                    <flux:input wire:model="variants.{{ $index }}.price" label="Price override" prefix="₦" description="Leave blank to use the base price." inputmode="decimal" placeholder="Optional" />
                                </div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-zinc-300 px-6 py-10 text-center dark:border-zinc-700">
                                <p class="font-semibold text-zinc-900 dark:text-white">No variants added</p>
                                <p class="mt-1 text-sm text-zinc-500">Add the sizes and colours customers can purchase.</p>
                                <flux:button wire:click="addVariant" type="button" variant="filled" size="sm" class="mt-4">Add first variant</flux:button>
                            </div>
                        @endforelse
                    </div>

                    @error('variants') <p class="mt-3 text-sm font-medium text-red-600">{{ $message }}</p> @enderror
                </section>
            @endif

            <section class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="font-display text-2xl font-semibold text-zinc-950 dark:text-white">Product images</h2>
                <p class="mt-1 text-sm text-zinc-500">Upload up to six clear images. The first image becomes the product cover. {{ $product ? 'New images save automatically.' : 'Images will be stored when you save the product.' }}</p>

                @if ($product?->images?->isNotEmpty())
                    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($product->images as $image)
                            <div class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-zinc-100">
                                <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text }}" class="size-full object-cover" />
                                @if ($image->is_primary)<span class="absolute left-2 top-2 rounded-full bg-black/70 px-2 py-1 text-xs font-semibold text-white">Cover</span>@endif
                                <button wire:click="removeImage({{ $image->id }})" wire:confirm="Remove this product image?" type="button" class="absolute bottom-2 right-2 rounded-lg bg-white px-2 py-1 text-xs font-semibold text-red-700 shadow">Remove</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($images !== [])
                    <div class="mt-6">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">Ready to save</p>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">{{ count($images) }} {{ Str::plural('image', count($images)) }} uploaded</span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            @foreach ($images as $index => $pendingImage)
                                <div wire:key="pending-image-{{ $index }}" class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-zinc-100">
                                    <img src="{{ $pendingImage->temporaryUrl() }}" alt="New product image preview" class="size-full object-cover" />
                                    <span class="absolute left-2 top-2 rounded-full bg-emerald-700 px-2 py-1 text-xs font-semibold text-white">New</span>
                                    <button wire:click="removePendingImage({{ $index }})" type="button" class="absolute bottom-2 right-2 rounded-lg bg-white px-2 py-1 text-xs font-semibold text-red-700 shadow">Remove</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <label class="mt-6 flex cursor-pointer flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-zinc-50 px-6 py-10 text-center hover:border-zinc-500 dark:border-zinc-600 dark:bg-zinc-800">
                    <span class="font-semibold text-zinc-800 dark:text-white">Choose product images</span>
                    <span class="mt-1 text-sm text-zinc-500">JPG, PNG or WebP · maximum 5 MB each</span>
                    <input wire:model="images" type="file" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" />
                </label>
                <div wire:loading.flex wire:target="images" class="mt-3 items-center gap-2 text-sm font-medium text-[#70263d]"><span class="size-2 animate-pulse rounded-full bg-[#70263d]"></span>Uploading and preparing previews…</div>
                <p x-cloak x-show="imageUploadFailed" class="mt-3 text-sm font-medium text-red-600">The image could not be uploaded. Please use a JPG, PNG or WebP image smaller than 5 MB and try again.</p>
                @error('images') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('images.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>
        </div>

        <aside class="h-fit rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm lg:sticky lg:top-8 dark:border-zinc-700 dark:bg-zinc-900">
            <p class="text-sm font-bold uppercase tracking-[0.14em] text-[#8b5e3c]">Publishing</p>
            <h2 class="mt-3 font-display text-2xl font-semibold text-zinc-950 dark:text-white">Publish your product</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-500">Save a private draft at any time. Publish when the details, pricing and at least one image are ready.</p>
            <div class="mt-6 space-y-3">
                <flux:button wire:click="saveDraft" wire:confirm="{{ $product?->status === ProductStatus::Published ? 'Unpublish this product and save it as a draft?' : 'Save this product as a draft?' }}" wire:loading.attr="disabled" wire:target="images,saveDraft,publish" x-bind:disabled="uploadingImages" type="button" variant="filled" class="w-full">{{ $product?->status === ProductStatus::Published ? 'Unpublish to draft' : 'Save draft' }}</flux:button>
                <flux:button wire:click="publish" wire:confirm="Publish this product directly to your storefront?" wire:loading.attr="disabled" wire:target="images,saveDraft,publish" x-bind:disabled="uploadingImages" type="button" variant="primary" class="w-full" data-test="publish-product">{{ $product?->status === ProductStatus::Published ? 'Update published product' : 'Publish product' }}</flux:button>
            </div>
            <p x-cloak x-show="uploadingImages" class="mt-3 text-sm font-medium text-[#70263d]">Please wait for the image upload to finish before saving.</p>
            <p class="mt-5 text-xs leading-5 text-zinc-500">Products are published by approved designers without additional administrator review.</p>
        </aside>
    </form>
</div>
