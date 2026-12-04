<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_staff_can_manage_product_categories(): void
    {
        $customer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();

        $this->actingAs($customer)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($administrator)->get(route('admin.categories.index'))->assertOk();
    }

    public function test_an_administrator_can_create_a_product_category(): void
    {
        $administrator = User::factory()->administrator()->create();

        Livewire::actingAs($administrator)
            ->test('pages::admin.catalog.categories')
            ->set('name', 'Womenswear')
            ->set('description', 'Contemporary dresses and separates.')
            ->set('sort_order', 1)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Womenswear',
            'slug' => 'womenswear',
            'is_active' => true,
        ]);
    }

    public function test_an_approved_designer_can_save_a_product_draft(): void
    {
        [$designer, $profile] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->set('form.name', 'Adire Wrap Dress')
            ->set('form.categoryId', $category->id)
            ->set('form.type', 'ready_to_wear')
            ->set('form.description', 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing for versatile everyday styling.')
            ->set('form.price', '25000.00')
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertRedirect(route('designer.products.index'));

        $this->assertDatabaseHas('products', [
            'designer_profile_id' => $profile->id,
            'name' => 'Adire Wrap Dress',
            'price_minor' => 2500000,
            'status' => ProductStatus::Draft->value,
        ]);
    }

    public function test_a_missing_category_is_named_plainly(): void
    {
        [$designer] = $this->approvedDesigner();

        $component = Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->call('saveDraft')
            ->assertHasErrors(['form.categoryId' => 'required']);

        $this->assertSame('The category field is required.', $component->errors()->first('form.categoryId'));
    }

    public function test_a_designer_can_filter_their_catalogue_to_recover_drafts(): void
    {
        [$designer, $profile] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);

        Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Draft,
            'type' => 'ready_to_wear',
            'name' => 'Unfinished Ankara Set',
            'slug' => 'unfinished-ankara-set',
            'description' => 'A private working draft for an Ankara set that the designer intends to complete and publish at a later date.',
            'price_minor' => 3000000,
            'currency' => 'NGN',
        ]);

        Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'type' => 'ready_to_wear',
            'name' => 'Published Adire Dress',
            'slug' => 'published-adire-dress',
            'description' => 'A completed and published Adire dress used to confirm that the draft filter only displays unfinished products.',
            'price_minor' => 4000000,
            'currency' => 'NGN',
            'published_at' => now(),
        ]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.index')
            ->assertSee('Drafts')
            ->assertSee('Unfinished Ankara Set')
            ->assertSee('Published Adire Dress')
            ->assertSee('☆ 0 ratings')
            ->assertSee('0 sold')
            ->set('status', 'draft')
            ->assertSee('Unfinished Ankara Set')
            ->assertSee('Continue draft')
            ->assertDontSee('Published Adire Dress');
    }

    public function test_a_product_requires_an_image_before_publication(): void
    {
        [$designer] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->set('form.name', 'Adire Wrap Dress')
            ->set('form.categoryId', $category->id)
            ->set('form.type', 'ready_to_wear')
            ->set('form.description', 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing for versatile everyday styling.')
            ->set('form.price', '25000.00')
            ->set('form.variants', [[
                'id' => null,
                'size' => 'M',
                'color_name' => 'Indigo',
                'color_hex' => '#243b6b',
                'sku' => '',
                'price' => '',
                'stock_quantity' => 5,
                'low_stock_threshold' => 2,
                'weight_grams' => 550,
            ]])
            ->call('publish')
            ->assertHasErrors(['form.images']);
    }

    public function test_uploaded_product_images_show_a_preview_before_saving(): void
    {
        Storage::fake('public');
        [$designer] = $this->approvedDesigner();

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->set('form.images', [UploadedFile::fake()->image('preview.jpg', 900, 1200)])
            ->assertSee('1 image uploaded')
            ->assertSee('Ready to save');
    }

    public function test_images_uploaded_to_an_existing_draft_are_saved_immediately(): void
    {
        Storage::fake('public');
        [$designer, $profile] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Draft,
            'type' => 'ready_to_wear',
            'name' => 'Sculpted Ankara Set',
            'slug' => 'sculpted-ankara-set',
            'description' => 'A structured Ankara set saved as a working draft while its final colours, stock and presentation images are prepared.',
            'price_minor' => 4500000,
            'currency' => 'NGN',
        ]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form', ['product' => $product])
            ->set('form.images', [UploadedFile::fake()->image('ankara-set.jpg', 900, 1200)])
            ->assertHasNoErrors()
            ->assertSet('form.images', []);

        $image = $product->images()->sole();

        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_a_designer_can_publish_a_product_with_an_image(): void
    {
        Storage::fake('public');
        [$designer] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->set('form.name', 'Adire Wrap Dress')
            ->set('form.categoryId', $category->id)
            ->set('form.type', 'ready_to_wear')
            ->set('form.description', 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing for versatile everyday styling.')
            ->set('form.price', '25000.00')
            ->set('form.images', [UploadedFile::fake()->image('dress.jpg', 900, 1200)])
            ->set('form.variants', [[
                'id' => null,
                'size' => 'M',
                'color_name' => 'Indigo',
                'color_hex' => '#243b6b',
                'sku' => 'AYO-DRESS-M-INDIGO',
                'price' => '',
                'stock_quantity' => 8,
                'low_stock_threshold' => 2,
                'weight_grams' => 550,
            ]])
            ->call('publish')
            ->assertHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertSame(ProductStatus::Published, $product->status);
        $this->assertNotNull($product->published_at);
        $this->assertCount(1, $product->images);
        $this->assertCount(1, $product->variants);
        $this->assertSame(8, $product->variants->first()->stock_quantity);
        Storage::disk('public')->assertExists($product->images->first()->path);
        $this->assertDatabaseHas('audit_logs', ['event' => 'product.published']);
    }

    public function test_ready_to_wear_requires_stock_before_publication(): void
    {
        Storage::fake('public');
        [$designer] = $this->approvedDesigner();
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.products.form')
            ->set('form.name', 'Adire Wrap Dress')
            ->set('form.categoryId', $category->id)
            ->set('form.type', 'ready_to_wear')
            ->set('form.description', 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing for versatile everyday styling.')
            ->set('form.price', '25000.00')
            ->set('form.images', [UploadedFile::fake()->image('dress.jpg', 900, 1200)])
            ->set('form.variants', [[
                'id' => null,
                'size' => 'M',
                'color_name' => 'Indigo',
                'color_hex' => '#243b6b',
                'sku' => '',
                'price' => '',
                'stock_quantity' => 0,
                'low_stock_threshold' => 2,
                'weight_grams' => 550,
            ]])
            ->call('publish')
            ->assertHasErrors(['form.variants']);
    }

    public function test_a_designer_cannot_edit_another_designers_product(): void
    {
        [, $ownerProfile] = $this->approvedDesigner('owner@example.test');
        [$otherDesigner] = $this->approvedDesigner('other@example.test');
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $ownerProfile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Draft,
            'type' => 'ready_to_wear',
            'name' => 'Private Draft',
            'slug' => 'private-draft',
            'description' => 'A private draft product that belongs to the original designer and cannot be edited by another approved designer account.',
            'price_minor' => 1000000,
            'currency' => 'NGN',
        ]);

        $this->actingAs($otherDesigner->refresh())
            ->get(route('designer.products.edit', $product))
            ->assertForbidden();
    }

    /** @return array{User, DesignerProfile} */
    private function approvedDesigner(?string $email = null): array
    {
        $designer = User::factory()->create($email ? ['email' => $email] : []);
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Studio '.str($designer->id),
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@studio'.$designer->id,
        ]);

        return [$designer, $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator))];
    }
}
