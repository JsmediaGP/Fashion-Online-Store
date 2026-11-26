<?php

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Livewire\Forms\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Services\Products\ProductService;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Product editor')] class extends Component {
    use WithFileUploads;

    public ProductForm $form;

    public ?Product $product = null;

    private ProductService $products;

    public function boot(ProductService $products): void
    {
        $this->products = $products;
    }

    public function mount(?Product $product = null): void
    {
        if (! $product?->exists) {
            $this->form->addVariant();

            return;
        }

        abort_unless($product->designer_profile_id === Auth::user()->designerProfile->id, 403);
        abort_unless($product->status->canBeEdited(), 422, 'This product cannot be edited.');

        $this->product = $product->load(['images', 'variants']);
        $this->form->fillFromProduct($this->product);

        if ($this->form->type === ProductType::ReadyToWear->value && $this->form->variants === []) {
            $this->form->addVariant();
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'form.type' && $this->form->type === ProductType::ReadyToWear->value && $this->form->variants === []) {
            $this->form->addVariant();
        }

        if ($property === 'form.images') {
            $this->saveUploadedImages();
        }
    }

    public function addVariant(): void
    {
        $this->form->addVariant();
    }

    public function removeVariant(int $index): void
    {
        $this->form->removeVariant($index);
    }

    public function removeImage(int $imageId): void
    {
        abort_unless($this->product, 404);

        $image = $this->product->images()->findOrFail($imageId);
        $this->product = $this->products->removeImage($this->product, $image);

        Flux::toast(variant: 'success', text: 'Image removed.');
    }

    public function removePendingImage(int $index): void
    {
        if (array_key_exists($index, $this->form->images)) {
            array_splice($this->form->images, $index, 1);
        }
    }

    public function saveDraft(): void
    {
        $this->persist(false);
    }

    public function publish(): void
    {
        $this->persist(true);
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function saveUploadedImages(): void
    {
        if ($this->form->images === []) {
            return;
        }

        $this->form->validateImages($this->product);

        if (! $this->product) {
            return;
        }

        $this->product = $this->products->storeImages($this->product, $this->form->images);
        $this->form->images = [];

        Flux::toast(variant: 'success', text: 'Product images uploaded and saved.');
    }

    private function persist(bool $publish): void
    {
        $data = $this->form->validatedData($publish);
        $this->form->validateImages($this->product);

        $existingImageCount = $this->product?->images()->count() ?? 0;
        if ($publish && $existingImageCount + count($this->form->images) === 0) {
            $this->addError('form.images', 'Add at least one product image before publishing.');

            return;
        }

        $user = Auth::user();
        $this->product = $this->products->save(
            actor: $user,
            designerProfile: $user->designerProfile,
            product: $this->product,
            data: $data,
            images: $this->form->images,
            publish: $publish,
            ipAddress: request()->ip(),
        );

        $this->form->images = [];
        Flux::toast(variant: 'success', text: $publish ? 'Product published to your storefront.' : 'Draft saved.');

        $this->redirectRoute('designer.products.index', navigate: true);
    }
};
