<div class="designer-page">
    <header class="designer-page-header">
        <a href="{{ route('designer.products.index') }}" class="designer-back-link" wire:navigate><flux:icon.arrow-left class="size-4" /> Products</a>
        <h1 class="designer-page-title">{{ $product ? 'Edit product' : 'Add a product' }}</h1>
        <p class="designer-page-copy">Create a clear, compelling listing for your public storefront.</p>
    </header>

    <form
        class="grid gap-8 xl:grid-cols-[1fr_20rem]"
        x-data="{ uploadingImages: false, imageUploadFailed: false }"
        x-on:livewire-upload-start="uploadingImages = true; imageUploadFailed = false"
        x-on:livewire-upload-finish="uploadingImages = false"
        x-on:livewire-upload-error="uploadingImages = false; imageUploadFailed = true"
        x-on:livewire-upload-cancel="uploadingImages = false"
    >
        <div class="space-y-8">
            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Product details</h2>
                <div class="mt-6 space-y-5">
                    <flux:input wire:model="form.name" label="Product name" placeholder="e.g. Adire wrap dress" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:select wire:model="form.categoryId" label="Category" placeholder="Select a category" required>
                            @foreach ($this->categories as $category)<flux:select.option value="{{ $category->id }}">{{ $category->name }}</flux:select.option>@endforeach
                        </flux:select>
                        <flux:select wire:model.live="form.type" label="Product type" required>
                            @foreach (\App\Enums\ProductType::cases() as $productType)<flux:select.option value="{{ $productType->value }}">{{ $productType->label() }}</flux:select.option>@endforeach
                        </flux:select>
                    </div>
                    <flux:textarea wire:model="form.description" label="Description" description="Explain the fit, silhouette, important details and what makes the piece distinctive." rows="7" maxlength="3000" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <flux:input wire:model="form.price" label="Price" prefix="₦" inputmode="decimal" placeholder="25000.00" required />
                        @if ($form->type === \App\Enums\ProductType::MadeToOrder->value)<flux:input wire:model="form.productionDays" label="Production time (days)" type="number" min="1" max="365" required />@endif
                    </div>
                    <flux:input wire:model="form.materials" label="Materials" placeholder="e.g. Cotton adire, lined bodice" />
                    <flux:textarea wire:model="form.careInstructions" label="Care instructions" rows="3" />
                </div>
            </section>

            @if ($form->type === \App\Enums\ProductType::ReadyToWear->value)
                <section class="designer-panel p-6 sm:p-8">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="designer-section-title">Sizes, colours and stock</h2>
                            <p class="mt-1 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Each size-and-colour combination is a separate sellable item with its own inventory.</p>
                        </div>
                        <flux:button wire:click="addVariant" type="button" variant="filled">Add variant</flux:button>
                    </div>

                    <div class="mt-7 space-y-4">
                        @forelse ($form->variants as $index => $variant)
                            <div wire:key="variant-{{ $variant['id'] ?? 'new-'.$index }}" class="rounded-2xl border border-asonex-gold/20 p-5 dark:border-white/10">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-8 items-center justify-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $index + 1 }}</span>
                                        <p class="font-semibold text-zinc-900 dark:text-white">{{ filled($variant['size']) || filled($variant['color_name']) ? trim(($variant['size'] ?: 'Size').' · '.($variant['color_name'] ?: 'Colour')) : 'New variant' }}</p>
                                    </div>
                                    <button wire:click="removeVariant({{ $index }})" type="button" class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-red-700 hover:text-red-800 dark:text-red-400">Remove</button>
                                </div>

                                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                    <flux:select wire:model="form.variants.{{ $index }}.size" label="Size" placeholder="Select size" required>
                                        @foreach ($form->sizeOptions as $sizeOption)<flux:select.option value="{{ $sizeOption }}">{{ $sizeOption }}</flux:select.option>@endforeach
                                    </flux:select>
                                    <flux:input wire:model="form.variants.{{ $index }}.color_name" label="Colour name" placeholder="e.g. Indigo" required />
                                    <div>
                                        <label for="variant-colour-{{ $index }}" class="block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Colour swatch</label>
                                        <div class="mt-2 flex h-10 items-center gap-3 rounded-lg border border-zinc-200 bg-white px-3 dark:border-zinc-700 dark:bg-zinc-800">
                                            <input id="variant-colour-{{ $index }}" wire:model="form.variants.{{ $index }}.color_hex" type="color" class="size-10 cursor-pointer rounded border-0 bg-transparent p-0" />
                                            <span class="text-sm text-zinc-500 dark:text-zinc-400">{{ $variant['color_hex'] ?: 'No colour' }}</span>
                                        </div>
                                        @error("form.variants.$index.color_hex") <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <flux:input wire:model="form.variants.{{ $index }}.stock_quantity" label="Stock quantity" type="number" min="0" required />
                                    <flux:input wire:model="form.variants.{{ $index }}.low_stock_threshold" label="Low-stock alert at" type="number" min="0" required />
                                    <flux:input wire:model="form.variants.{{ $index }}.weight_grams" label="Weight" suffix="g" type="number" min="1" placeholder="Optional" />
                                    <flux:input wire:model="form.variants.{{ $index }}.sku" label="SKU" description="Leave blank to generate automatically." placeholder="Optional" />
                                    <flux:input wire:model="form.variants.{{ $index }}.price" label="Price override" prefix="₦" description="Leave blank to use the base price." inputmode="decimal" placeholder="Optional" />
                                </div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-asonex-gold/40 px-6 py-10 text-center dark:border-zinc-700">
                                <p class="font-semibold text-zinc-900 dark:text-white">No variants added</p>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Add the sizes and colours customers can purchase.</p>
                                <flux:button wire:click="addVariant" type="button" variant="filled" size="sm" class="mt-4">Add first variant</flux:button>
                            </div>
                        @endforelse
                    </div>

                    @error('form.variants') <p class="mt-3 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </section>
            @endif

            <section class="designer-panel p-6 sm:p-8">
                <h2 class="designer-section-title">Product images</h2>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Upload up to six clear images. The first image becomes the product cover. {{ $product ? 'New images save automatically.' : 'Images will be stored when you save the product.' }}</p>

                @if ($product?->images?->isNotEmpty())
                    <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($product->images as $image)
                            <div class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-zinc-100">
                                <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text }}" class="size-full object-cover" />
                                @if ($image->is_primary)<span class="absolute left-2 top-2 rounded-full bg-black/70 px-2 py-1 text-xs font-semibold text-white">Cover</span>@endif
                                <button wire:click="removeImage({{ $image->id }})" wire:confirm="Remove this product image?" type="button" class="absolute bottom-2 right-2 min-h-10 rounded-lg bg-white px-3 text-xs font-semibold text-red-700 shadow">Remove</button>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($form->images !== [])
                    <div class="mt-6">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">Ready to save</p>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">{{ count($form->images) }} {{ \Illuminate\Support\Str::plural('image', count($form->images)) }} uploaded</span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            @foreach ($form->images as $index => $pendingImage)
                                <div wire:key="pending-image-{{ $index }}" class="group relative aspect-[4/3] overflow-hidden rounded-2xl bg-zinc-100">
                                    <img src="{{ $pendingImage->temporaryUrl() }}" alt="New product image preview" class="size-full object-cover" />
                                    <span class="absolute left-2 top-2 rounded-full bg-emerald-700 px-2 py-1 text-xs font-semibold text-white">New</span>
                                    <button wire:click="removePendingImage({{ $index }})" type="button" class="absolute bottom-2 right-2 min-h-10 rounded-lg bg-white px-3 text-xs font-semibold text-red-700 shadow">Remove</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <label class="mt-6 flex cursor-pointer flex-col items-center justify-center rounded-2xl border border-dashed border-asonex-gold/40 bg-asonex-ivory/50 px-6 py-10 text-center hover:border-asonex-gold dark:border-white/20 dark:bg-white/5">
                    <span class="font-semibold text-zinc-800 dark:text-white">Choose product images</span>
                    <span class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">JPG, PNG or WebP · maximum 5 MB each</span>
                    <input wire:model="form.images" type="file" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" />
                </label>
                <div wire:loading.flex wire:target="form.images" class="mt-3 items-center gap-2 text-sm font-medium text-asonex-emerald"><span class="size-2 animate-pulse rounded-full bg-asonex-emerald"></span>Uploading and preparing previews…</div>
                <p x-cloak x-show="imageUploadFailed" class="mt-3 text-sm font-medium text-red-600 dark:text-red-400">The image could not be uploaded. Please use a JPG, PNG or WebP image smaller than 5 MB and try again.</p>
                @error('form.images') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                @error('form.images.*') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </section>
        </div>

        <aside class="h-fit designer-panel p-6 xl:sticky xl:top-8">
            <p class="designer-eyebrow !text-asonex-wine dark:!text-asonex-gold">Publishing</p>
            <h2 class="mt-3 designer-section-title">Publish your product</h2>
            <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">Save a private draft at any time. Publish when the details, pricing and at least one image are ready.</p>
            <div class="mt-6 space-y-3">
                <flux:button wire:click="saveDraft" wire:confirm="{{ $product?->status === \App\Enums\ProductStatus::Published ? 'Unpublish this product and save it as a draft?' : 'Save this product as a draft?' }}" wire:loading.attr="disabled" wire:target="form.images,saveDraft,publish" x-bind:disabled="uploadingImages" type="button" variant="filled" class="w-full">{{ $product?->status === \App\Enums\ProductStatus::Published ? 'Unpublish to draft' : 'Save draft' }}</flux:button>
                <flux:button wire:click="publish" wire:confirm="Publish this product directly to your storefront?" wire:loading.attr="disabled" wire:target="form.images,saveDraft,publish" x-bind:disabled="uploadingImages" type="button" variant="primary" class="w-full" data-test="publish-product">{{ $product?->status === \App\Enums\ProductStatus::Published ? 'Update published product' : 'Publish product' }}</flux:button>
            </div>
            <p x-cloak x-show="uploadingImages" class="mt-3 text-sm font-medium text-asonex-emerald">Please wait for the image upload to finish before saving.</p>
            <p class="mt-5 text-xs leading-5 text-zinc-500 dark:text-zinc-400">Products are published by approved designers without additional administrator review.</p>
        </aside>
    </form>
</div>
