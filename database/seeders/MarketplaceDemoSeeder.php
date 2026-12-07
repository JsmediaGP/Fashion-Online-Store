<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\DesignerApplicationStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PayoutAccountStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Category;
use App\Models\DesignerApplication;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MarketplaceDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public const PASSWORD = 'password';

    /** @var list<array{name: string, owner: string, city: string, state: string}> */
    private const DESIGNERS = [
        ['name' => 'Aso & Thread', 'owner' => 'Amara Okeke', 'city' => 'Ikeja', 'state' => 'Lagos'],
        ['name' => 'Àrà Studio', 'owner' => 'Damilola Adebayo', 'city' => 'Ile-Ife', 'state' => 'Osun'],
        ['name' => 'Arewa Loom', 'owner' => 'Zainab Musa', 'city' => 'Kaduna', 'state' => 'Kaduna'],
        ['name' => 'Oma Textile House', 'owner' => 'Chinonso Eze', 'city' => 'Enugu', 'state' => 'Enugu'],
        ['name' => 'Kora Atelier', 'owner' => 'Maryam Bello', 'city' => 'Wuse', 'state' => 'Federal Capital Territory'],
    ];

    /** @var array<string, array{name: string, description: string}> */
    private const CATEGORIES = [
        'dresses' => ['name' => 'Dresses', 'description' => 'Contemporary dresses for everyday and occasion wear.'],
        'sets' => ['name' => 'Two-piece Sets', 'description' => 'Coordinated tops, skirts and trousers.'],
        'traditional' => ['name' => 'Traditional Wear', 'description' => 'Nigerian silhouettes and heritage textiles.'],
        'tops' => ['name' => 'Tops', 'description' => 'Blouses, shirts and statement tops.'],
        'bottoms' => ['name' => 'Bottoms', 'description' => 'Tailored trousers and skirts.'],
        'outerwear' => ['name' => 'Outerwear', 'description' => 'Jackets, dusters and lightweight layers.'],
    ];

    /** @var list<array{name: string, category: string, material: string}> */
    private const PRODUCTS = [
        ['name' => 'Adire Wrap Dress', 'category' => 'dresses', 'material' => 'Hand-dyed adire cotton'],
        ['name' => 'Sculpted Ankara Set', 'category' => 'sets', 'material' => 'Premium Ankara cotton'],
        ['name' => 'Aso-Oke Panel Dress', 'category' => 'dresses', 'material' => 'Aso-oke and cotton blend'],
        ['name' => 'Relaxed Senator Set', 'category' => 'traditional', 'material' => 'Breathable senator fabric'],
        ['name' => 'Statement Sleeve Blouse', 'category' => 'tops', 'material' => 'Cotton and organza'],
        ['name' => 'Wide-leg Tailored Trousers', 'category' => 'bottoms', 'material' => 'Structured crepe'],
        ['name' => 'Embroidered Kaftan', 'category' => 'traditional', 'material' => 'Soft linen blend'],
        ['name' => 'Reversible Kimono Jacket', 'category' => 'outerwear', 'material' => 'Ankara and cotton twill'],
        ['name' => 'Pleated Midi Skirt', 'category' => 'bottoms', 'material' => 'Printed cotton poplin'],
        ['name' => 'Contemporary Agbada Set', 'category' => 'traditional', 'material' => 'Textured cotton with embroidery'],
    ];

    /** @var list<array{name: string, hex: string}> */
    private const COLOURS = [
        ['name' => 'Indigo', 'hex' => '#243B6B'],
        ['name' => 'Rust', 'hex' => '#A34A28'],
        ['name' => 'Emerald', 'hex' => '#176B55'],
        ['name' => 'Gold', 'hex' => '#C7922D'],
        ['name' => 'Wine', 'hex' => '#70263D'],
        ['name' => 'Black', 'hex' => '#1F1F1F'],
    ];

    /** @var list<string> */
    private const MEDIA_SOURCES = [
        'products/demo/adire-wrap-dress.jpg',
        'products/demo/sculpted-ankara-set.jpg',
        'products/demo/model-lagos.jpg',
        'products/demo/designers-studio.jpg',
        'products/demo/hero-abuja.jpg',
    ];

    public function run(): void
    {
        $this->prepareSourceMedia();

        DB::transaction(function (): void {
            $password = Hash::make(self::PASSWORD);
            $categories = $this->categories();
            $this->superAdministrator($password);

            $profiles = [];

            foreach (self::DESIGNERS as $index => $designer) {
                $profiles[] = $this->designer($index + 1, $designer, $categories, $password);
            }

            $shoppers = $this->shoppers($password);
            $this->personalCart($shoppers[0], $profiles);
            $this->secondaryCart($shoppers[1], $profiles);
            $this->orderScenarios($shoppers, $profiles);
        });
    }

    /** @return array<string, Category> */
    private function categories(): array
    {
        $categories = [];

        foreach (self::CATEGORIES as $slug => $data) {
            $categories[$slug] = Category::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'],
                'is_active' => true,
                'sort_order' => count($categories) + 1,
            ]);
        }

        return $categories;
    }

    private function superAdministrator(string $password): void
    {
        User::query()->create([
            'name' => 'Asonex Super Admin',
            'email' => 'admin@fashionhub.test',
            'password' => $password,
            'phone' => '+2348000000001',
            'role' => UserRole::Administrator,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'terms_version' => config('marketplace.policy_version'),
            'terms_accepted_at' => now(),
            'designer_agreement_version' => config('marketplace.designer_agreement_version'),
            'designer_agreement_accepted_at' => now(),
        ]);
    }

    /**
     * @param  array{name: string, owner: string, city: string, state: string}  $data
     * @param  array<string, Category>  $categories
     */
    private function designer(int $number, array $data, array $categories, string $password): DesignerProfile
    {
        $email = "designer{$number}@fashionhub.test";
        $slug = 'demo-'.Str::slug(Str::ascii($data['name']));
        $categoryNames = array_column(self::CATEGORIES, 'name');
        $user = User::query()->create([
            'name' => $data['owner'],
            'email' => $email,
            'password' => $password,
            'phone' => '+234810000'.str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            'role' => UserRole::Designer,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'terms_version' => config('marketplace.policy_version'),
            'terms_accepted_at' => now(),
            'designer_agreement_version' => config('marketplace.designer_agreement_version'),
            'designer_agreement_accepted_at' => now(),
        ]);
        $application = DesignerApplication::query()->create([
            'user_id' => $user->id,
            'status' => DesignerApplicationStatus::Approved,
            'brand_name' => $data['name'],
            'slug' => $slug,
            'business_phone' => $user->phone,
            'city' => $data['city'],
            'state' => $data['state'],
            'years_experience' => 4 + $number,
            'categories' => $categoryNames,
            'bio' => "{$data['name']} creates modern Nigerian fashion with confident silhouettes, thoughtful finishing and locally inspired details.",
            'instagram_handle' => '@'.Str::replace('-', '', $slug),
            'submitted_at' => now()->subMonths(3),
            'reviewed_at' => now()->subMonths(3),
        ]);
        $profile = DesignerProfile::query()->create([
            'user_id' => $user->id,
            'designer_application_id' => $application->id,
            'status' => DesignerProfileStatus::Active,
            'brand_name' => $data['name'],
            'slug' => $slug,
            'bio' => $application->bio,
            'city' => $data['city'],
            'state' => $data['state'],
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
            'pickup_address' => "12 Fashion Avenue, {$data['city']}, {$data['state']}",
            'return_policy' => 'Ready-to-wear items may be returned unworn within seven days.',
            'alteration_policy' => 'Minor fit adjustments are available by arrangement.',
            'is_published' => true,
            'profile_completed_at' => now()->subMonths(3),
            'published_at' => now()->subMonths(3),
            'approved_at' => now()->subMonths(3),
        ]);

        $nameMatches = $number !== 2;
        $profile->payoutAccount()->create([
            'bank_code' => '058',
            'bank_name' => 'Guaranty Trust Bank',
            'account_number' => '012345678'.$number,
            'account_last_four' => '678'.$number,
            'account_name' => $nameMatches ? Str::upper(Str::ascii($data['owner'])) : 'KEMI OGUNDIPE',
            'name_matches' => $nameMatches,
            'status' => $nameMatches ? PayoutAccountStatus::Verified : PayoutAccountStatus::Pending,
            'verified_automatically' => $nameMatches,
            'review_note' => $nameMatches ? null : 'This account name does not match your name or business, so Asonex will check it before sending payouts.',
            'recipient_code' => 'SIM_RCP_DEMO_'.$number,
        ]);

        foreach (self::PRODUCTS as $productIndex => $productData) {
            $this->product($profile, $categories, $number, $productIndex + 1, $productData);
        }

        return $profile;
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array{name: string, category: string, material: string}  $data
     */
    private function product(
        DesignerProfile $profile,
        array $categories,
        int $designerNumber,
        int $productNumber,
        array $data,
    ): void {
        $basePrice = 2_200_000 + ($designerNumber * 275_000) + ($productNumber * 185_000);
        $product = Product::query()->create([
            'designer_profile_id' => $profile->id,
            'category_id' => $categories[$data['category']]->id,
            'status' => ProductStatus::Published,
            'type' => ProductType::ReadyToWear,
            'name' => $data['name'],
            'slug' => $profile->slug.'-'.str_pad((string) $productNumber, 2, '0', STR_PAD_LEFT).'-'.Str::slug($data['name']),
            'description' => "{$data['name']} by {$profile->brand_name} combines a comfortable contemporary fit with careful Nigerian craftsmanship.",
            'price_minor' => $basePrice,
            'currency' => 'NGN',
            'materials' => $data['material'],
            'care_instructions' => 'Gentle hand wash or dry clean. Press on low heat.',
            'published_at' => now()->subDays(($designerNumber * 12) + $productNumber),
        ]);

        $this->productImages($product, $designerNumber, $productNumber);
        $this->productVariants($product, $designerNumber, $productNumber, $basePrice);
    }

    private function productImages(Product $product, int $designerNumber, int $productNumber): void
    {
        $imageCount = 6 + ($productNumber % 3);

        for ($index = 0; $index < $imageCount; $index++) {
            $source = self::MEDIA_SOURCES[($designerNumber + $productNumber + $index) % count(self::MEDIA_SOURCES)];
            $path = sprintf('products/demo-seed/designer-%02d/product-%02d/image-%02d.jpg', $designerNumber, $productNumber, $index + 1);

            if (! Storage::disk('public')->copy($source, $path)) {
                throw new RuntimeException("Could not prepare demo product image {$path}.");
            }

            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name.' view '.($index + 1),
                'sort_order' => $index,
                'is_primary' => $index === 0,
            ]);
        }
    }

    private function productVariants(Product $product, int $designerNumber, int $productNumber, int $basePrice): void
    {
        $sizes = $productNumber % 3 === 0 ? ['S', 'M', 'L', 'XL'] : ['S', 'M', 'L'];
        $colourCount = $productNumber % 2 === 0 ? 3 : 2;

        foreach ($sizes as $sizeIndex => $size) {
            for ($colourIndex = 0; $colourIndex < $colourCount; $colourIndex++) {
                $colour = self::COLOURS[($designerNumber + $productNumber + $colourIndex) % count(self::COLOURS)];
                $priceMinor = $sizeIndex === 0 && $colourIndex === 0
                    ? null
                    : $basePrice + (($sizeIndex + 1) * 125_000) + ($colourIndex * 175_000);

                $product->variants()->create([
                    'sku' => sprintf('DEMO-D%02d-P%02d-%s-%s', $designerNumber, $productNumber, $size, Str::upper(Str::substr($colour['name'], 0, 3))),
                    'size' => $size,
                    'color_name' => $colour['name'],
                    'color_hex' => $colour['hex'],
                    'price_minor' => $priceMinor,
                    'stock_quantity' => 8 + (($designerNumber + $productNumber + $sizeIndex + $colourIndex) % 13),
                    'low_stock_threshold' => 3,
                    'weight_grams' => 450 + (($productNumber + $sizeIndex) * 70),
                    'is_active' => true,
                ]);
            }
        }
    }

    /** @return list<User> */
    private function shoppers(string $password): array
    {
        $accounts = [
            ['name' => 'Your Test Shopper', 'email' => 'you@fashionhub.test', 'phone' => '+2348090000001'],
            ['name' => 'Ada Shopper', 'email' => 'shopper2@fashionhub.test', 'phone' => '+2348090000002'],
            ['name' => 'Tobi Shopper', 'email' => 'shopper3@fashionhub.test', 'phone' => '+2348090000003'],
        ];

        return array_map(fn (array $account): User => User::query()->create([
            ...$account,
            'password' => $password,
            'role' => UserRole::Customer,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'terms_version' => config('marketplace.policy_version'),
            'terms_accepted_at' => now(),
            'designer_agreement_version' => config('marketplace.designer_agreement_version'),
            'designer_agreement_accepted_at' => now(),
        ]), $accounts);
    }

    /** @param list<DesignerProfile> $profiles */
    private function personalCart(User $shopper, array $profiles): void
    {
        $cart = Cart::query()->create(['user_id' => $shopper->id]);

        foreach ([0, 1, 2, 3, 4] as $index) {
            $variant = $profiles[$index]->products()->orderBy('id')->skip($index)->firstOrFail()->variants()->firstOrFail();
            $cart->items()->create([
                'product_variant_id' => $variant->id,
                'quantity' => $index % 2 === 0 ? 1 : 2,
            ]);
        }
    }

    /** @param list<DesignerProfile> $profiles */
    private function secondaryCart(User $shopper, array $profiles): void
    {
        $cart = Cart::query()->create(['user_id' => $shopper->id]);

        foreach ([6, 8] as $productOffset) {
            $variant = $profiles[0]->products()->orderBy('id')->skip($productOffset)->firstOrFail()->variants()->firstOrFail();
            $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        }
    }

    /**
     * @param  list<User>  $shoppers
     * @param  list<DesignerProfile>  $profiles
     */
    private function orderScenarios(array $shoppers, array $profiles): void
    {
        $this->order($shoppers[1], $profiles[0], 1, OrderStatus::AwaitingPayment, PaymentStatus::Pending, FulfilmentMethod::CourierDelivery);
        $this->order($shoppers[1], $profiles[1], 2, OrderStatus::Confirmed, PaymentStatus::Paid, FulfilmentMethod::Pickup);
        $this->order($shoppers[1], $profiles[2], 3, OrderStatus::Processing, PaymentStatus::Paid, FulfilmentMethod::LocalDelivery);
        $this->order($shoppers[2], $profiles[3], 4, OrderStatus::Shipped, PaymentStatus::Paid, FulfilmentMethod::TerminalDelivery, '482731');
        $this->order($shoppers[2], $profiles[4], 5, OrderStatus::ReadyForPickup, PaymentStatus::Paid, FulfilmentMethod::Pickup, '615204');
        $deliveredOrder = $this->order($shoppers[2], $profiles[0], 6, OrderStatus::Delivered, PaymentStatus::Paid, FulfilmentMethod::CourierDelivery, '739185');

        $deliveredOrder->review()->create([
            'designer_profile_id' => $profiles[0]->id,
            'user_id' => $shoppers[2]->id,
            'rating' => 5,
            'comment' => 'Excellent finishing, accurate sizing and thoughtful packaging.',
            'published_at' => now()->subDay(),
        ]);
    }

    private function order(
        User $shopper,
        DesignerProfile $profile,
        int $sequence,
        OrderStatus $status,
        PaymentStatus $paymentStatus,
        FulfilmentMethod $method,
        ?string $confirmationCode = null,
    ): DesignerOrder {
        $product = $profile->products()->orderBy('id')->skip(($sequence - 1) % 10)->firstOrFail();
        $variant = $product->variants()->orderBy('id')->skip($sequence % 3)->firstOrFail();
        $quantity = $sequence % 2 === 0 ? 2 : 1;
        $subtotal = $variant->effectivePriceMinor() * $quantity;
        $deliveryFee = $method->requiresQuote() ? 350_000 + ($sequence * 50_000) : 0;
        $orderNumber = 'FH-DEMO-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $placedAt = now()->subDays(12 - $sequence);
        $order = Order::query()->create([
            'user_id' => $shopper->id,
            'order_number' => $orderNumber,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'currency' => 'NGN',
            'subtotal_minor' => $subtotal,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => $subtotal + $deliveryFee,
            'contact_name' => $shopper->name,
            'contact_email' => $shopper->email,
            'contact_phone' => $shopper->phone,
            'address_line_one' => $method === FulfilmentMethod::Pickup ? null : '24 Demo Crescent',
            'city' => $method === FulfilmentMethod::Pickup ? null : 'Ile-Ife',
            'state' => $method === FulfilmentMethod::Pickup ? null : 'Osun',
            'delivery_instructions' => $method === FulfilmentMethod::Pickup ? null : 'Call before arrival.',
            'customer_note' => 'Demo order for end-to-end marketplace testing.',
            'placed_at' => $placedAt,
        ]);
        $designerOrder = $order->designerOrders()->create([
            'designer_profile_id' => $profile->id,
            'reference' => $orderNumber.'-01',
            'designer_brand_name' => $profile->brand_name,
            'status' => $status,
            'fulfilment_method' => $method,
            'subtotal_minor' => $subtotal,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => $subtotal + $deliveryFee,
            'pickup_address' => $method === FulfilmentMethod::Pickup ? $profile->pickup_address : null,
            'tracking_reference' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered], true) ? 'DEMO-TRACK-'.$sequence : null,
            'fulfilment_note' => $this->fulfilmentNote($status),
            'confirmed_at' => $paymentStatus === PaymentStatus::Paid ? $placedAt->copy()->addHour() : null,
            'processing_at' => in_array($status, [OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::ReadyForPickup, OrderStatus::Delivered], true) ? $placedAt->copy()->addHours(4) : null,
            'shipped_at' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered], true) ? $placedAt->copy()->addDays(2) : null,
            'ready_for_pickup_at' => $status === OrderStatus::ReadyForPickup ? $placedAt->copy()->addDays(2) : null,
            'delivered_at' => $status === OrderStatus::Delivered ? $placedAt->copy()->addDays(4) : null,
        ]);
        $designerOrder->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'designer_brand_name' => $profile->brand_name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'color_hex' => $variant->color_hex,
            'image_path' => $product->primaryImage()->value('path'),
            'unit_price_minor' => $variant->effectivePriceMinor(),
            'quantity' => $quantity,
            'line_total_minor' => $subtotal,
        ]);
        $variant->decrement('stock_quantity', $quantity);

        if ($method->requiresQuote()) {
            $designerOrder->deliveryQuote()->create([
                'status' => DeliveryQuoteStatus::Accepted,
                'fulfilment_method' => $method,
                'origin_state' => $profile->state,
                'origin_city' => $profile->city,
                'destination_state' => 'Osun',
                'destination_city' => 'Ile-Ife',
                'provider_name' => $method === FulfilmentMethod::TerminalDelivery ? 'Ife Central Park' : 'GIG Logistics',
                'service_name' => $method->label(),
                'origin_terminal' => $method === FulfilmentMethod::TerminalDelivery ? $profile->city.' Main Park' : null,
                'destination_terminal' => $method === FulfilmentMethod::TerminalDelivery ? 'Ile-Ife Central Park' : null,
                'delivery_fee_minor' => $deliveryFee - 50_000,
                'packaging_fee_minor' => 50_000,
                'total_fee_minor' => $deliveryFee,
                'estimated_min_days' => 1,
                'estimated_max_days' => 4,
                'designer_note' => 'Demo route-specific delivery quote.',
                'revision' => 1,
                'expires_at' => now()->addDays(7),
                'quoted_at' => $placedAt,
                'accepted_at' => $placedAt->copy()->addMinutes(30),
            ]);
        }

        if ($paymentStatus === PaymentStatus::Paid) {
            $order->paymentTransactions()->create([
                'provider' => 'paystack',
                'reference' => 'DEMO-PAY-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'status' => PaymentTransactionStatus::Successful,
                'amount_minor' => $order->total_minor,
                'currency' => 'NGN',
                'payer_email' => $shopper->email,
                'provider_transaction_id' => 90_000 + $sequence,
                'gateway_response' => 'Successful demo payment',
                'initialized_at' => $placedAt,
                'paid_at' => $placedAt->copy()->addMinutes(20),
                'verified_at' => $placedAt->copy()->addMinutes(21),
            ]);
        }

        if ($confirmationCode !== null) {
            $confirmed = $status === OrderStatus::Delivered;
            $designerOrder->fulfilment()->create([
                'provider_name' => $method->requiresQuote() ? 'GIG Logistics' : null,
                'service_name' => $method->label(),
                'tracking_reference' => $method->requiresQuote() ? 'DEMO-TRACK-'.$sequence : null,
                'waybill_number' => $method === FulfilmentMethod::TerminalDelivery ? 'DEMO-WB-'.$sequence : null,
                'proof_path' => $method->requiresQuote() ? 'fulfilment-proofs/demo/dispatch-proof.jpg' : null,
                'proof_original_name' => $method->requiresQuote() ? 'dispatch-proof.jpg' : null,
                'proof_mime' => $method->requiresQuote() ? 'image/jpeg' : null,
                'confirmation_code' => $confirmationCode,
                'confirmation_code_hash' => Hash::make($confirmationCode),
                'confirmed_by_user_id' => $confirmed ? $shopper->id : null,
                'confirmation_method' => $confirmed ? FulfilmentConfirmationMethod::CustomerAccount : null,
                'expected_delivery_at' => $method->requiresQuote() ? $placedAt->copy()->addDays(4)->toDateString() : null,
                'dispatched_at' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered], true) ? $placedAt->copy()->addDays(2) : null,
                'ready_for_pickup_at' => $status === OrderStatus::ReadyForPickup ? $placedAt->copy()->addDays(2) : null,
                'confirmed_at' => $confirmed ? $placedAt->copy()->addDays(4) : null,
            ]);
        }

        return $designerOrder;
    }

    private function fulfilmentNote(OrderStatus $status): ?string
    {
        return match ($status) {
            OrderStatus::Processing => 'The designer is preparing and quality-checking this order.',
            OrderStatus::Shipped => 'The parcel has left the designer and is awaiting delivery.',
            OrderStatus::ReadyForPickup => 'The order is ready at the designer pickup location.',
            OrderStatus::Delivered => 'The customer confirmed receipt of this order.',
            default => null,
        };
    }

    private function prepareSourceMedia(): void
    {
        $publicDisk = Storage::disk('public');
        $sources = [
            'products/demo/adire-wrap-dress.jpg' => $this->localMediaOr('app/public/products/demo/adire-wrap-dress.jpg', 'images/editorial/designers-studio.jpg'),
            'products/demo/sculpted-ankara-set.jpg' => $this->localMediaOr('app/public/products/demo/sculpted-ankara-set.jpg', 'images/editorial/hero-abuja.jpg'),
            'products/demo/model-lagos.jpg' => public_path('images/editorial/model-lagos.jpg'),
            'products/demo/designers-studio.jpg' => public_path('images/editorial/designers-studio.jpg'),
            'products/demo/hero-abuja.jpg' => public_path('images/editorial/hero-abuja.jpg'),
            'designer-profiles/demo/logo.jpg' => public_path('images/editorial/model-lagos.jpg'),
            'designer-profiles/demo/cover.jpg' => public_path('images/editorial/designers-studio.jpg'),
        ];

        foreach ($sources as $target => $source) {
            if (! is_file($source)) {
                throw new RuntimeException("Required demo media is missing: {$source}");
            }

            $contents = file_get_contents($source);

            if ($contents === false || ! $publicDisk->put($target, $contents)) {
                throw new RuntimeException("Could not prepare demo media: {$target}");
            }
        }

        $publicDisk->deleteDirectory('products/demo-seed');
        $proof = $publicDisk->get('products/demo/adire-wrap-dress.jpg');

        if (! Storage::disk('local')->put('fulfilment-proofs/demo/dispatch-proof.jpg', $proof)) {
            throw new RuntimeException('Could not prepare the private demo dispatch proof.');
        }
    }

    /**
     * Fresh checkouts do not include uploaded files, so use a bundled image when one is missing.
     */
    private function localMediaOr(string $storagePath, string $bundledPath): string
    {
        $localPath = storage_path($storagePath);

        return is_file($localPath) ? $localPath : public_path($bundledPath);
    }
}
