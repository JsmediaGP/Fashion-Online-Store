<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CouponType;
use App\Enums\CustomRequestStatus;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\DesignerApplicationStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\FabricSource;
use App\Enums\FulfilmentMethod;
use App\Enums\IssueParty;
use App\Enums\IssueReason;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\SupportTopic;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerApplication;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\Product;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\DeliveryPricingNeeded;
use App\Notifications\DesignerOrderPaid;
use App\Notifications\OrderPlaced;
use App\Notifications\PaymentConfirmed;
use App\Services\PlatformFee;
use App\Services\ReportWindowService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Accounts and orders placed at the exact point where each workflow can be tested.
 * Requires the accounts and products created by MarketplaceDemoSeeder.
 */
class WorkflowTestSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function (): void {
            $password = Hash::make(MarketplaceDemoSeeder::PASSWORD);
            $shopper = $this->accounts($password);
            $this->applications($password);
            $this->orders($shopper);
            $this->notifications($shopper);
            $this->issues($shopper);
            $this->payouts($shopper);
            $this->addresses($shopper);
            $this->availability();
            $this->customOrdersNeedingAttention();
            $this->growthTools($shopper);
        });
    }

    private function accounts(string $password): User
    {
        $this->user('Asonex Support Staff', 'staff@fashionhub.test', $password, ['role' => UserRole::Staff]);
        $this->user('Suspended Shopper', 'suspended@fashionhub.test', $password, ['status' => AccountStatus::Suspended]);
        $this->user('Unverified Shopper', 'unverified@fashionhub.test', $password, ['email_verified_at' => null]);
        $this->user('New Shopper', 'new@fashionhub.test', $password);

        return $this->user('Order Test Shopper', 'orders@fashionhub.test', $password);
    }

    private function addresses(User $shopper): void
    {
        $shopper->deliveryAddresses()->createMany([
            ['label' => 'Home', 'contact_name' => $shopper->name, 'contact_phone' => '+2348070000001', 'address_line_one' => '24 Test Crescent', 'city' => 'Ile-Ife', 'state' => 'Osun', 'is_default' => true],
            ['label' => 'Office', 'contact_name' => $shopper->name, 'contact_phone' => '+2348070000001', 'address_line_one' => '8 Marina Road', 'address_line_two' => 'Third floor', 'city' => 'Lagos Island', 'state' => 'Lagos', 'delivery_instructions' => 'Leave with reception.'],
        ]);
    }

    private function availability(): void
    {
        DesignerProfile::query()->where('slug', 'demo-oma-textile-house')->update(['away_from' => today()->subDay(), 'away_until' => today()->addDays(6), 'availability_note' => 'Attending a fabric fair in Aba.']);
        DesignerProfile::query()->where('slug', 'demo-kora-atelier')->update(['is_accepting_orders' => false, 'availability_note' => 'Finishing wedding season orders.']);
        DesignerProfile::query()->where('slug', 'demo-ara-studio')->update(['custom_order_limit' => 1]);
    }

    private function customOrdersNeedingAttention(): void
    {
        CustomRequest::query()->whereNull('status_changed_at')->update(['status_changed_at' => now()]);

        CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0001')->update(['status_changed_at' => now()->subDays(4)]);
        CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0002')->update(['status_changed_at' => now()->subDays(6)]);
        CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0014')->update(['desired_date' => today()->subDays(2), 'status_changed_at' => now()->subDays(9)]);
        CustomQuote::query()->whereRelation('customRequest', 'reference', 'ASX-DEMO-CUS-0014')->update(['expected_completion_date' => today()->subDays(2)]);
    }

    private function growthTools(User $shopper): void
    {
        Coupon::query()->create(['code' => 'WELCOME50', 'description' => 'Half the platform fee on a first order.', 'type' => CouponType::Percent, 'value' => 50, 'max_per_customer' => 1]);
        Coupon::query()->create(['code' => 'FREEFEE', 'description' => 'Switched off example.', 'type' => CouponType::Percent, 'value' => 100, 'is_active' => false]);

        $products = Product::query()->where('status', ProductStatus::Published)->orderBy('id')->take(4)->get();
        $products->each(fn (Product $product, int $index) => $product->update(['featured_at' => now()->subMinutes($index)]));
        $products->take(2)->each(fn (Product $product) => $shopper->wishlistItems()->create(['product_id' => $product->id]));

        SupportMessage::query()->create([
            'reference' => 'ASX-HELP-TEST-0001',
            'user_id' => $shopper->id,
            'name' => $shopper->name,
            'email' => $shopper->email,
            'topic' => SupportTopic::Order,
            'order_reference' => 'TEST-ACCEPT-DELIVERY',
            'message' => 'I accepted the delivery price but I am not sure when the item will be sent.',
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function user(string $name, string $email, string $password, array $attributes = []): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'phone' => '+2348070000001',
            'role' => UserRole::Customer,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
            'terms_version' => config('marketplace.policy_version'),
            'terms_accepted_at' => now(),
            'designer_agreement_version' => config('marketplace.designer_agreement_version'),
            'designer_agreement_accepted_at' => now(),
            ...$attributes,
        ]);
    }

    private function applications(string $password): void
    {
        $this->application('Ngozi Adeyemi', 'applicant@fashionhub.test', 'Ngozi Couture', $password, DesignerApplicationStatus::UnderReview);
        $this->application('Kunle Bakare', 'revision@fashionhub.test', 'Bakare Bespoke', $password, DesignerApplicationStatus::RevisionRequested, 'Please add a portfolio link showing at least five finished pieces.');
    }

    private function application(string $name, string $email, string $brand, string $password, DesignerApplicationStatus $status, ?string $notes = null): void
    {
        $user = $this->user($name, $email, $password, ['onboarding_path' => 'designer']);

        DesignerApplication::query()->create([
            'user_id' => $user->id,
            'status' => $status,
            'brand_name' => $brand,
            'slug' => str($brand)->slug()->toString(),
            'business_phone' => '+2348070000002',
            'city' => 'Ibadan',
            'state' => 'Oyo',
            'years_experience' => 6,
            'categories' => ['Ready-to-wear', 'Custom orders'],
            'bio' => "{$brand} makes contemporary Nigerian occasion wear with careful hand finishing and reliable fittings.",
            'review_notes' => $notes,
            'submitted_at' => now()->subDays(2),
            'reviewed_at' => $notes === null ? null : now()->subDay(),
        ]);
    }

    private function orders(User $shopper): void
    {
        $now = CarbonImmutable::now();
        $designers = DesignerProfile::query()->where('slug', 'like', 'demo-%')->orderBy('id')->get();
        [$first, $second] = [$designers->firstOrFail(), $designers->skip(1)->firstOrFail()];

        $this->order($shopper, 'TEST-REMINDER', OrderStatus::AwaitingPayment, $now->subHours(19), [[$first, FulfilmentMethod::Pickup]]);

        $this->order($shopper, 'TEST-EXPIRED', OrderStatus::AwaitingPayment, $now->subHours(30), [[$first, FulfilmentMethod::Pickup]])
            ->update(['payment_reminder_sent_at' => $now->subHours(7)]);

        $this->order($shopper, 'TEST-TWO-DESIGNERS', OrderStatus::AwaitingPayment, $now->subHour(), [
            [$first, FulfilmentMethod::Pickup],
            [$second, FulfilmentMethod::Pickup],
        ]);

        $this->deliveryQuote($this->order($shopper, 'TEST-PRICE-DELIVERY', OrderStatus::AwaitingDeliveryQuote, $now->subHours(2), [[$first, FulfilmentMethod::CourierDelivery]]));

        $this->deliveryQuote($this->order($shopper, 'TEST-ACCEPT-DELIVERY', OrderStatus::AwaitingDeliveryQuote, $now->subHours(5), [[$second, FulfilmentMethod::CourierDelivery]]), $now->subHours(3));

        $this->deliveryQuote($this->order($shopper, 'TEST-DELIVERY-EXPIRED', OrderStatus::AwaitingDeliveryQuote, $now->subDays(4), [[$second, FulfilmentMethod::CourierDelivery]]));

        $this->paid($this->order($shopper, 'TEST-PAID', OrderStatus::Confirmed, $now->subHours(6), [[$first, FulfilmentMethod::Pickup]]));

        $underReview = $this->paid($this->order($shopper, 'TEST-CANCEL-REVIEW', OrderStatus::Processing, $now->subDay(), [[$first, FulfilmentMethod::Pickup]]));
        $this->cancellation($underReview, CancellationRequester::Customer, CancellationRequestStatus::PendingReview, CancellationEligibility::ManualReview, 'My event was postponed, so I no longer need this outfit.', $shopper);

        $latePayment = $this->paid($this->order($shopper, 'TEST-LATE-PAYMENT', OrderStatus::Cancelled, $now->subDays(2), [[$second, FulfilmentMethod::Pickup]]));
        $this->cancellation($latePayment, CancellationRequester::System, CancellationRequestStatus::RefundPending, CancellationEligibility::FullRefund, 'Payment was received after this order had been cancelled.');
    }

    private function payouts(User $shopper): void
    {
        $designers = DesignerProfile::query()->where('slug', 'like', 'demo-%')->orderBy('id')->get();
        $first = $designers->firstOrFail();
        $this->designerWithoutBankDetails($shopper->password);

        $order = $this->paid($this->order($shopper, 'TEST-CUSTOM-START', OrderStatus::Confirmed, CarbonImmutable::now()->subHours(2), [[$first, FulfilmentMethod::Pickup]]));
        $designerOrder = $order->designerOrders()->firstOrFail();

        CustomRequest::query()->create([
            'user_id' => $shopper->id,
            'designer_profile_id' => $first->id,
            'designer_order_id' => $designerOrder->id,
            'reference' => 'TEST-CUSTOM-REQUEST',
            'status' => CustomRequestStatus::Confirmed,
            'outfit_type' => 'Embroidered kaftan',
            'description' => 'A fitted kaftan with gold neckline embroidery for a naming ceremony.',
            'desired_date' => now()->addWeeks(4),
            'fabric_source' => FabricSource::Designer,
            'quantity' => 1,
            'fulfilment_method' => FulfilmentMethod::Pickup,
            'contact_name' => $shopper->name,
            'contact_email' => $shopper->email,
            'contact_phone' => (string) $shopper->phone,
            'measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 38, 'waist' => 32, 'sleeve' => 24]],
            'submitted_at' => now()->subDays(3),
        ]);
    }

    private function designerWithoutBankDetails(string $password): void
    {
        $designer = $this->user('Bola Adeniyi', 'nobank@fashionhub.test', $password, ['role' => UserRole::Designer]);

        $application = DesignerApplication::query()->create([
            'user_id' => $designer->id,
            'status' => DesignerApplicationStatus::Approved,
            'brand_name' => 'Bola Adeniyi Studio',
            'slug' => 'bola-adeniyi-studio',
            'business_phone' => (string) $designer->phone,
            'city' => 'Abeokuta',
            'state' => 'Ogun',
            'years_experience' => 3,
            'categories' => ['Dresses'],
            'bio' => 'A new designer who has not added bank details yet.',
            'submitted_at' => now()->subDays(2),
            'reviewed_at' => now()->subDay(),
        ]);

        DesignerProfile::query()->create([
            'user_id' => $designer->id,
            'designer_application_id' => $application->id,
            'status' => DesignerProfileStatus::Active,
            'brand_name' => 'Bola Adeniyi Studio',
            'slug' => 'bola-adeniyi-studio',
            'bio' => 'A new designer who has not added bank details yet.',
            'city' => 'Abeokuta',
            'state' => 'Ogun',
            'categories' => ['Dresses'],
            'business_email' => $designer->email,
            'business_phone' => (string) $designer->phone,
            'approved_at' => now(),
        ]);
    }

    private function issues(User $shopper): void
    {
        $designer = DesignerProfile::query()->where('slug', 'like', 'demo-%')->orderBy('id')->firstOrFail();

        $this->delivered($shopper, $designer, 'TEST-REPORT');
        $this->issue($this->delivered($shopper, $designer, 'TEST-RESPOND'), IssueStatus::AwaitingDesigner);
        $this->issue($this->delivered($shopper, $designer, 'TEST-RETURN'), IssueStatus::AwaitingReturn);
        $this->issue($this->delivered($shopper, $designer, 'TEST-DISPUTE'), IssueStatus::UnderReview, 'The item was checked and photographed before dispatch.');
        $this->issue($this->delivered($shopper, $designer, 'TEST-REFUND-DUE'), IssueStatus::RefundPending);
        $this->delivered($shopper, $designer, 'TEST-PAYOUT-READY', CarbonImmutable::now()->subDays(3));
    }

    private function delivered(User $shopper, DesignerProfile $designer, string $number, ?CarbonImmutable $deliveredAt = null): DesignerOrder
    {
        $deliveredAt ??= CarbonImmutable::now()->subHours(3);
        $order = $this->paid($this->order($shopper, $number, OrderStatus::Delivered, $deliveredAt->subDays(4), [[$designer, FulfilmentMethod::Pickup]]));
        $designerOrder = $order->designerOrders()->firstOrFail();
        $designerOrder->update(['delivered_at' => $deliveredAt]);
        app(ReportWindowService::class)->start($designerOrder);

        return $designerOrder;
    }

    private function issue(DesignerOrder $designerOrder, IssueStatus $status, ?string $response = null): void
    {
        OrderIssue::query()->create([
            'reference' => 'ASX-CASE-'.$designerOrder->order->order_number,
            'order_id' => $designerOrder->order_id,
            'designer_order_id' => $designerOrder->id,
            'opened_by_user_id' => $designerOrder->order->user_id,
            'reason' => IssueReason::Faulty,
            'remedy' => IssueRemedy::Refund,
            'responsible_party' => IssueParty::Designer,
            'status' => $status,
            'description' => 'The side seam opened the first time I tried it on.',
            'designer_response' => $response,
            'refund_amount_minor' => $designerOrder->total_minor,
            'due_at' => match ($status) {
                IssueStatus::AwaitingDesigner => now()->addDays(2),
                IssueStatus::AwaitingReturn => now()->addDays(5),
                default => null,
            },
        ]);
        app(ReportWindowService::class)->refreshPayout($designerOrder);
    }

    private function notifications(User $shopper): void
    {
        $designer = DesignerProfile::query()->where('slug', 'like', 'demo-%')->orderBy('id')->firstOrFail()->user;
        $administrator = User::query()->where('email', 'admin@fashionhub.test')->firstOrFail();

        $paid = $shopper->orders()->where('order_number', 'TEST-PAID')->firstOrFail();
        $unpaid = $shopper->orders()->where('order_number', 'TEST-TWO-DESIGNERS')->firstOrFail();

        Notification::sendNow($shopper, new PaymentConfirmed($paid->order_number, $paid->formattedTotal()), ['database']);
        Notification::sendNow($shopper, new OrderPlaced($unpaid->order_number, $unpaid->formattedTotal(), false), ['database']);
        Notification::sendNow($designer, new DesignerOrderPaid('TEST-PAID-01', $paid->formattedTotal()), ['database']);
        Notification::sendNow($designer, new DeliveryPricingNeeded('TEST-PRICE-DELIVERY-01'), ['database']);
        Notification::sendNow($administrator, new CustomRequestUpdated('Designer application to review', 'Ngozi Couture submitted a designer application.', route('admin.designer-applications.index')), ['database']);
    }

    /** @param list<array{DesignerProfile, FulfilmentMethod}> $parts */
    private function order(User $shopper, string $number, OrderStatus $status, CarbonImmutable $placedAt, array $parts): Order
    {
        $order = Order::query()->create([
            'user_id' => $shopper->id,
            'order_number' => $number,
            'status' => $status,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NGN',
            'subtotal_minor' => 0,
            'delivery_fee_minor' => 0,
            'total_minor' => 0,
            'contact_name' => $shopper->name,
            'contact_email' => $shopper->email,
            'contact_phone' => (string) $shopper->phone,
            'address_line_one' => '24 Test Crescent',
            'city' => 'Ile-Ife',
            'state' => 'Osun',
            'placed_at' => $placedAt,
        ]);

        foreach ($parts as $index => [$designer, $method]) {
            $this->designerOrder($order, $designer, $method, $index + 1);
        }

        $subtotal = (int) $order->designerOrders()->sum('subtotal_minor');
        $platformFee = app(PlatformFee::class)->calculate($subtotal);
        $order->update(['subtotal_minor' => $subtotal, 'platform_fee_minor' => $platformFee, 'total_minor' => $subtotal + $platformFee]);

        return $order;
    }

    private function designerOrder(Order $order, DesignerProfile $designer, FulfilmentMethod $method, int $sequence): DesignerOrder
    {
        $product = $designer->products()->with('primaryImage')->orderBy('id')->firstOrFail();
        $variant = $product->variants()->where('stock_quantity', '>', 0)->orderBy('id')->firstOrFail();
        $price = $variant->effectivePriceMinor();

        $designerOrder = $order->designerOrders()->create([
            'designer_profile_id' => $designer->id,
            'reference' => "{$order->order_number}-0{$sequence}",
            'designer_brand_name' => $designer->brand_name,
            'status' => $order->status,
            'fulfilment_method' => $method,
            'subtotal_minor' => $price,
            'delivery_fee_minor' => 0,
            'total_minor' => $price,
            'pickup_address' => $method === FulfilmentMethod::Pickup ? $designer->pickup_address : null,
            'confirmed_at' => in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Processing], true) ? $order->placed_at->addHour() : null,
            'processing_at' => $order->status === OrderStatus::Processing ? $order->placed_at->addHours(2) : null,
            'cancelled_at' => $order->status === OrderStatus::Cancelled ? $order->placed_at->addDay() : null,
            'cancellation_reason' => $order->status === OrderStatus::Cancelled ? 'Payment was not completed in time, so the reserved items were released.' : null,
        ]);
        $designerOrder->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'designer_brand_name' => $designer->brand_name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'color_hex' => $variant->color_hex,
            'image_path' => $product->primaryImage?->path,
            'unit_price_minor' => $price,
            'quantity' => 1,
            'line_total_minor' => $price,
        ]);

        if ($order->status !== OrderStatus::Cancelled) {
            $variant->decrement('stock_quantity');
        }

        return $designerOrder;
    }

    private function deliveryQuote(Order $order, ?CarbonImmutable $quotedAt = null): void
    {
        $designerOrder = $order->designerOrders()->with('designerProfile')->firstOrFail();

        $designerOrder->deliveryQuote()->create([
            'status' => $quotedAt === null ? DeliveryQuoteStatus::Requested : DeliveryQuoteStatus::Quoted,
            'fulfilment_method' => $designerOrder->fulfilment_method,
            'origin_state' => $designerOrder->designerProfile?->state,
            'origin_city' => $designerOrder->designerProfile?->city,
            'destination_state' => $order->state,
            'destination_city' => $order->city,
            ...($quotedAt === null ? [] : [
                'provider_name' => 'GIG Logistics',
                'service_name' => 'Doorstep delivery',
                'delivery_fee_minor' => 350_000,
                'packaging_fee_minor' => 50_000,
                'total_fee_minor' => 400_000,
                'estimated_min_days' => 2,
                'estimated_max_days' => 4,
                'revision' => 1,
                'quoted_at' => $quotedAt,
                'expires_at' => now()->addDays(3),
            ]),
        ]);
    }

    private function paid(Order $order): Order
    {
        $order->update(['payment_status' => PaymentStatus::Paid]);
        $order->paymentTransactions()->create([
            'provider' => 'paystack',
            'reference' => "PAY-{$order->order_number}",
            'status' => PaymentTransactionStatus::Successful,
            'amount_minor' => $order->total_minor,
            'currency' => 'NGN',
            'payer_email' => $order->contact_email,
            'gateway_response' => 'Successful demo payment',
            'initialized_at' => $order->placed_at,
            'paid_at' => $order->placed_at->addHour(),
            'verified_at' => $order->placed_at->addHour(),
        ]);

        return $order;
    }

    private function cancellation(Order $order, CancellationRequester $requester, CancellationRequestStatus $status, CancellationEligibility $eligibility, string $reason, ?User $requestedBy = null): void
    {
        $designerOrder = $order->designerOrders()->firstOrFail();

        $designerOrder->cancellationRequests()->create([
            'order_id' => $order->id,
            'requested_by_user_id' => $requestedBy?->id,
            'requester' => $requester,
            'status' => $status,
            'eligibility' => $eligibility,
            'reason' => $reason,
            'refund_amount_minor' => $status === CancellationRequestStatus::RefundPending ? $designerOrder->total_minor : null,
        ]);
    }
}
