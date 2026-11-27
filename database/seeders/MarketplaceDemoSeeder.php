<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\DesignerApplicationStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DesignerApplication;
use App\Models\DesignerProfile;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MarketplaceDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /** @var list<array{name: string, city: string, state: string}> */
    private const DESIGNERS = [
        ['name' => 'Aso & Thread', 'city' => 'Ikeja', 'state' => 'Lagos'],
        ['name' => 'Naya Studio', 'city' => 'Lekki', 'state' => 'Lagos'],
        ['name' => 'Zuri Lagos', 'city' => 'Yaba', 'state' => 'Lagos'],
        ['name' => 'Arewa Loom', 'city' => 'Kaduna', 'state' => 'Kaduna'],
        ['name' => 'Eko Silhouette', 'city' => 'Victoria Island', 'state' => 'Lagos'],
        ['name' => 'Kora Atelier', 'city' => 'Wuse', 'state' => 'Abuja'],
        ['name' => 'Ivie House', 'city' => 'Benin City', 'state' => 'Edo'],
        ['name' => 'Oma Textile Co.', 'city' => 'Enugu', 'state' => 'Enugu'],
        ['name' => 'Adunni Collective', 'city' => 'Ibadan', 'state' => 'Oyo'],
        ['name' => 'Mira by Amaka', 'city' => 'Port Harcourt', 'state' => 'Rivers'],
    ];

    /** @var array<string, array{name: string, description: string}> */
    private const CATEGORIES = [
        'dresses' => ['name' => 'Dresses', 'description' => 'Contemporary dresses for everyday and occasion wear.'],
        'two-piece-sets' => ['name' => 'Two-piece Sets', 'description' => 'Coordinated tops, skirts and trousers.'],
        'traditional-wear' => ['name' => 'Traditional Wear', 'description' => 'Nigerian silhouettes and heritage textiles.'],
        'tops' => ['name' => 'Tops', 'description' => 'Blouses, shirts and statement tops.'],
        'bottoms' => ['name' => 'Bottoms', 'description' => 'Tailored trousers and skirts.'],
        'outerwear' => ['name' => 'Outerwear', 'description' => 'Jackets, dusters and lightweight layers.'],
    ];

    /** @var list<array{name: string, category: string}> */
    private const GARMENTS = [
        ['name' => 'Wrap Dress', 'category' => 'dresses'],
        ['name' => 'Midi Dress', 'category' => 'dresses'],
        ['name' => 'Trouser Set', 'category' => 'two-piece-sets'],
        ['name' => 'Skirt Set', 'category' => 'two-piece-sets'],
        ['name' => 'Kaftan', 'category' => 'traditional-wear'],
        ['name' => 'Agbada Set', 'category' => 'traditional-wear'],
        ['name' => 'Statement Blouse', 'category' => 'tops'],
        ['name' => 'Wide-leg Trousers', 'category' => 'bottoms'],
        ['name' => 'Kimono Jacket', 'category' => 'outerwear'],
        ['name' => 'Panelled Skirt', 'category' => 'bottoms'],
    ];

    /** @var list<string> */
    private const COLLECTIONS = ['Indigo', 'Sienna', 'Kente', 'Coral', 'Palm'];

    /** @var list<array{name: string, hex: string}> */
    private const COLOURS = [
        ['name' => 'Indigo', 'hex' => '#243B6B'],
        ['name' => 'Rust', 'hex' => '#A34A28'],
        ['name' => 'Emerald', 'hex' => '#176B55'],
        ['name' => 'Gold', 'hex' => '#C7922D'],
        ['name' => 'Wine', 'hex' => '#70263D'],
        ['name' => 'Black', 'hex' => '#1F1F1F'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = $this->categories();
            $password = Hash::make('password');

            foreach (self::DESIGNERS as $designerIndex => $designer) {
                $this->seedDesigner($designerIndex + 1, $designer, $categories, $password);
            }

            $this->seedShoppers($password);
        });
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $categories = [];

        foreach (self::CATEGORIES as $slug => $category) {
            $categories[$slug] = Category::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                    'sort_order' => count($categories) + 1,
                ],
            );
        }

        return $categories;
    }

    /**
     * @param  array{name: string, city: string, state: string}  $designer
     * @param  array<string, Category>  $categories
     */
    private function seedDesigner(int $designerNumber, array $designer, array $categories, string $password): void
    {
        $number = str_pad((string) $designerNumber, 2, '0', STR_PAD_LEFT);
        $email = "designer{$number}@fashionhub.test";
        $slug = 'demo-'.Str::slug($designer['name']);
        $categoryNames = array_column(self::CATEGORIES, 'name');

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $designer['name'].' Owner',
                'password' => $password,
                'phone' => '+234810000'.str_pad((string) $designerNumber, 4, '0', STR_PAD_LEFT),
                'role' => UserRole::Designer,
                'status' => AccountStatus::Active,
                'email_verified_at' => now(),
            ],
        );

        $application = DesignerApplication::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'status' => DesignerApplicationStatus::Approved,
                'brand_name' => $designer['name'],
                'slug' => $slug,
                'business_phone' => $user->phone,
                'city' => $designer['city'],
                'state' => $designer['state'],
                'years_experience' => 4 + $designerNumber,
                'categories' => $categoryNames,
                'bio' => $designer['name'].' creates modern Nigerian fashion with confident silhouettes, thoughtful finishing and locally inspired details.',
                'instagram_handle' => '@'.Str::replace('-', '', $slug),
                'submitted_at' => now()->subMonths(3),
                'reviewed_at' => now()->subMonths(3),
            ],
        );

        $profile = DesignerProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'designer_application_id' => $application->id,
                'status' => DesignerProfileStatus::Active,
                'brand_name' => $designer['name'],
                'slug' => $slug,
                'bio' => $application->bio,
                'city' => $designer['city'],
                'state' => $designer['state'],
                'categories' => $categoryNames,
                'business_email' => $email,
                'business_phone' => $user->phone,
                'instagram_handle' => $application->instagram_handle,
                'logo_path' => 'designer-profiles/demo/logo.jpg',
                'cover_image_path' => 'designer-profiles/demo/cover.jpg',
                'offers_ready_to_wear' => true,
                'offers_custom_orders' => true,
                'turnaround_min_days' => 5,
                'turnaround_max_days' => 14,
                'pickup_available' => true,
                'delivery_available' => true,
                'pickup_address' => 'Demo pickup location, '.$designer['city'].', '.$designer['state'],
                'return_policy' => 'Ready-to-wear items may be returned unworn within seven days.',
                'alteration_policy' => 'Minor fit adjustments are available by arrangement.',
                'is_published' => true,
                'profile_completed_at' => now()->subMonths(3),
                'published_at' => now()->subMonths(3),
                'approved_at' => now()->subMonths(3),
            ],
        );

        for ($productNumber = 1; $productNumber <= 50; $productNumber++) {
            $this->seedProduct($profile, $categories, $designerNumber, $productNumber);
        }
    }

    /** @param array<string, Category> $categories */
    private function seedProduct(DesignerProfile $profile, array $categories, int $designerNumber, int $productNumber): void
    {
        $garment = self::GARMENTS[($productNumber - 1) % count(self::GARMENTS)];
        $collection = self::COLLECTIONS[intdiv($productNumber - 1, count(self::GARMENTS))];
        $name = $collection.' '.$garment['name'];
        $productType = $productNumber <= 40 ? ProductType::ReadyToWear : ProductType::MadeToOrder;
        $basePrice = 2_400_000 + ($designerNumber * 125_000) + ($productNumber * 85_000);
        $productNumberLabel = str_pad((string) $productNumber, 3, '0', STR_PAD_LEFT);

        $product = Product::query()->updateOrCreate(
            ['slug' => $profile->slug.'-'.$productNumberLabel.'-'.Str::slug($name)],
            [
                'designer_profile_id' => $profile->id,
                'category_id' => $categories[$garment['category']]->id,
                'status' => ProductStatus::Published,
                'type' => $productType,
                'name' => $name,
                'description' => $name.' by '.$profile->brand_name.' is cut for an elegant, comfortable fit and finished by Nigerian makers.',
                'price_minor' => $basePrice,
                'currency' => 'NGN',
                'materials' => $productNumber % 2 === 0 ? 'Premium Ankara cotton blend' : 'Cotton, linen and locally sourced trim',
                'care_instructions' => 'Gentle hand wash or dry clean. Press on low heat.',
                'production_days' => $productType === ProductType::MadeToOrder ? 7 + ($productNumber % 5) : null,
                'published_at' => now()->subMinutes(($designerNumber * 100) + $productNumber),
            ],
        );

        $product->images()->updateOrCreate(
            ['sort_order' => 0],
            [
                'path' => $productNumber % 2 === 0
                    ? 'products/demo/sculpted-ankara-set.jpg'
                    : 'products/demo/adire-wrap-dress.jpg',
                'alt_text' => $name.' by '.$profile->brand_name,
                'is_primary' => true,
            ],
        );

        if ($productType === ProductType::MadeToOrder) {
            return;
        }

        if ($productNumber > 30) {
            $this->seedVariant($product, $designerNumber, $productNumber, 'One Size', self::COLOURS[$productNumber % count(self::COLOURS)], null, 8);

            return;
        }

        $colours = [
            self::COLOURS[$productNumber % count(self::COLOURS)],
            self::COLOURS[($productNumber + 2) % count(self::COLOURS)],
        ];

        foreach (['S', 'M', 'L'] as $sizeIndex => $size) {
            foreach ($colours as $colourIndex => $colour) {
                $price = $sizeIndex === 0 && $colourIndex === 0
                    ? null
                    : $basePrice + ($sizeIndex * 150_000) + ($colourIndex * 250_000);
                $stock = 4 + (($designerNumber + $productNumber + $sizeIndex + $colourIndex) % 9);

                $this->seedVariant($product, $designerNumber, $productNumber, $size, $colour, $price, $stock);
            }
        }
    }

    /** @param array{name: string, hex: string} $colour */
    private function seedVariant(Product $product, int $designerNumber, int $productNumber, string $size, array $colour, ?int $priceMinor, int $stockQuantity): void
    {
        $sku = sprintf(
            'DEMO-D%02d-P%03d-%s-%s',
            $designerNumber,
            $productNumber,
            Str::upper(Str::replace(' ', '', $size)),
            Str::upper(Str::substr($colour['name'], 0, 3)),
        );

        $product->variants()->updateOrCreate(
            ['size' => $size, 'color_name' => $colour['name']],
            [
                'sku' => $sku,
                'color_hex' => $colour['hex'],
                'price_minor' => $priceMinor,
                'stock_quantity' => $stockQuantity,
                'low_stock_threshold' => 2,
                'weight_grams' => 450 + (($productNumber % 5) * 100),
                'is_active' => true,
            ],
        );
    }

    private function seedShoppers(string $password): void
    {
        $shoppers = [
            ['name' => 'Ada Shopper', 'email' => 'shopper01@fashionhub.test', 'phone' => '+2348090000001'],
            ['name' => 'Tobi Shopper', 'email' => 'shopper02@fashionhub.test', 'phone' => '+2348090000002'],
            ['name' => 'Zainab Shopper', 'email' => 'shopper03@fashionhub.test', 'phone' => '+2348090000003'],
        ];

        foreach ($shoppers as $shopper) {
            User::query()->updateOrCreate(
                ['email' => $shopper['email']],
                [
                    'name' => $shopper['name'],
                    'password' => $password,
                    'phone' => $shopper['phone'],
                    'role' => UserRole::Customer,
                    'status' => AccountStatus::Active,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
