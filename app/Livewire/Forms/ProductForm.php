<?php

namespace App\Livewire\Forms;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class ProductForm extends Form
{
    public string $name = '';

    public int|string|null $categoryId = null;

    public string $type = 'ready_to_wear';

    public string $description = '';

    public string $price = '';

    public string $materials = '';

    public string $careInstructions = '';

    public int|string|null $productionDays = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $images = [];

    /** @var array<int, array<string, mixed>> */
    public array $variants = [];

    public bool $publishing = false;

    /** @var array<int, string> */
    public array $sizeOptions = ['One Size', 'XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'];

    public function fillFromProduct(Product $product): void
    {
        $this->name = $product->name;
        $this->categoryId = $product->category_id;
        $this->type = $product->type->value;
        $this->description = $product->description;
        $this->price = number_format($product->price_minor / 100, 2, '.', '');
        $this->materials = $product->materials ?? '';
        $this->careInstructions = $product->care_instructions ?? '';
        $this->productionDays = $product->production_days;
        $this->variants = $product->variants->map(fn (ProductVariant $variant): array => [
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

    /** @return array<string, mixed> */
    public function validatedData(bool $publish): array
    {
        $this->normaliseMoneyFields();
        $this->publishing = $publish;

        $data = $this->validate($this->rules());
        $data['variants'] = array_values(array_filter(
            $data['variants'],
            fn (array $variant): bool => filled($variant['size'] ?? null) && filled($variant['color_name'] ?? null),
        ));

        $this->validateVariantInventory($data['variants']);

        return $data;
    }

    public function validateImages(?Product $product): void
    {
        $this->validate([
            'images' => ['array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $existingImageCount = $product?->images()->count() ?? 0;
        if ($existingImageCount + count($this->images) > 6) {
            $this->fail('images', 'A product can have up to six images.');
        }
    }

    /**
     * Names people see in error messages, so they read "category" instead of "category id".
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'categoryId' => 'category',
            'productionDays' => 'production time',
            'careInstructions' => 'care instructions',
        ];
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'categoryId' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'type' => ['required', Rule::enum(ProductType::class)],
            'description' => ['required', 'string', 'min:80', 'max:3000'],
            'price' => ['required', 'numeric', 'min:100', 'max:999999999.99'],
            'materials' => ['nullable', 'string', 'max:500'],
            'careInstructions' => ['nullable', 'string', 'max:1000'],
            'productionDays' => [Rule::requiredIf($this->type === ProductType::MadeToOrder->value), 'nullable', 'integer', 'min:1', 'max:365'],
            'images' => ['array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variants' => ['array', 'max:100'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.size' => [Rule::requiredIf($this->publishing && $this->type === ProductType::ReadyToWear->value), 'nullable', Rule::in($this->sizeOptions)],
            'variants.*.color_name' => [Rule::requiredIf($this->publishing && $this->type === ProductType::ReadyToWear->value), 'nullable', 'string', 'max:60'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'variants.*.sku' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/'],
            'variants.*.price' => ['nullable', 'numeric', 'min:100', 'max:999999999.99'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0', 'max:9999999'],
            'variants.*.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:9999999'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    private function normaliseMoneyFields(): void
    {
        $this->price = str_replace([',', ' '], '', $this->price);

        foreach ($this->variants as $index => $variant) {
            $this->variants[$index]['price'] = str_replace([',', ' '], '', (string) ($variant['price'] ?? ''));
        }
    }

    /** @param array<int, array<string, mixed>> $variants */
    private function validateVariantInventory(array $variants): void
    {
        if ($this->type !== ProductType::ReadyToWear->value) {
            return;
        }

        if ($this->publishing && $variants === []) {
            $this->fail('variants', 'Add at least one size and colour option before publishing.');
        }

        if ($this->publishing && collect($variants)->sum(fn (array $variant): int => (int) $variant['stock_quantity']) < 1) {
            $this->fail('variants', 'Add stock to at least one variant before publishing.');
        }

        $combinations = [];
        $skus = [];

        foreach ($variants as $index => $variant) {
            $combination = str((string) $variant['size'].'|'.(string) $variant['color_name'])->trim()->lower()->toString();
            if (in_array($combination, $combinations, true)) {
                $this->fail("variants.{$index}.color_name", 'This size and colour combination is already listed.');
            }
            $combinations[] = $combination;

            $sku = str((string) ($variant['sku'] ?? ''))->trim()->upper()->toString();
            if ($sku === '') {
                continue;
            }

            if (in_array($sku, $skus, true)) {
                $this->fail("variants.{$index}.sku", 'Each SKU must be unique.');
            }

            $isAlreadyUsed = ProductVariant::query()
                ->where('sku', $sku)
                ->when($variant['id'] ?? null, fn ($query, int $id) => $query->whereKeyNot($id))
                ->exists();

            if ($isAlreadyUsed) {
                $this->fail("variants.{$index}.sku", 'This SKU is already in use.');
            }

            $skus[] = $sku;
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $this->getPropertyName().'.'.$field => $message,
        ]);
    }
}
