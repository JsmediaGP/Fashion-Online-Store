<?php

namespace Database\Seeders;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\DeliveryQuoteStatus;
use App\Enums\FabricSource;
use App\Enums\FittingStatus;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductionStage;
use App\Enums\ProductType;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\MeasurementProfile;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CustomOrderDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /** @var list<array{customer: string, designer: int, status: CustomRequestStatus, outfit: string, method: FulfilmentMethod}> */
    private const SCENARIOS = [
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 1, 'status' => CustomRequestStatus::Submitted, 'outfit' => 'Hand-beaded reception dress', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 1, 'status' => CustomRequestStatus::QuoteSent, 'outfit' => 'Adire wedding guest dress', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'you@fashionhub.test', 'designer' => 1, 'status' => CustomRequestStatus::AwaitingPayment, 'outfit' => 'Modern three-piece agbada', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 1, 'status' => CustomRequestStatus::InProduction, 'outfit' => 'Corseted Ankara evening gown', 'method' => FulfilmentMethod::LocalDelivery],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 1, 'status' => CustomRequestStatus::Completed, 'outfit' => 'Custom linen senator set', 'method' => FulfilmentMethod::Pickup],

        ['customer' => 'shopper3@fashionhub.test', 'designer' => 2, 'status' => CustomRequestStatus::Reviewing, 'outfit' => 'Contemporary aso-oke iro and buba', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 2, 'status' => CustomRequestStatus::ChangesRequested, 'outfit' => 'Sculpted peplum and wrapper set', 'method' => FulfilmentMethod::LocalDelivery],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 2, 'status' => CustomRequestStatus::Confirmed, 'outfit' => 'Bespoke double-breasted suit', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 2, 'status' => CustomRequestStatus::Fitting, 'outfit' => 'Handwoven anniversary dress', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 2, 'status' => CustomRequestStatus::Ready, 'outfit' => 'Embellished traditional wedding gown', 'method' => FulfilmentMethod::Pickup],

        ['customer' => 'you@fashionhub.test', 'designer' => 3, 'status' => CustomRequestStatus::Submitted, 'outfit' => 'Layered modest occasion dress', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 3, 'status' => CustomRequestStatus::QuoteSent, 'outfit' => 'Embroidered northern kaftan', 'method' => FulfilmentMethod::TerminalDelivery],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 3, 'status' => CustomRequestStatus::AwaitingDeliveryQuote, 'outfit' => 'Royal blue ceremonial agbada', 'method' => FulfilmentMethod::TerminalDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 3, 'status' => CustomRequestStatus::InProduction, 'outfit' => 'Luxury baban riga ensemble', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 3, 'status' => CustomRequestStatus::Completed, 'outfit' => 'Monogrammed senator ensemble', 'method' => FulfilmentMethod::CourierDelivery],

        ['customer' => 'shopper2@fashionhub.test', 'designer' => 4, 'status' => CustomRequestStatus::Reviewing, 'outfit' => 'Aso-ebi corset and six-piece skirt', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'you@fashionhub.test', 'designer' => 4, 'status' => CustomRequestStatus::ChangesRequested, 'outfit' => 'Pearl-detailed civil wedding dress', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 4, 'status' => CustomRequestStatus::AwaitingPayment, 'outfit' => 'Velvet dinner tuxedo', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 4, 'status' => CustomRequestStatus::Fitting, 'outfit' => 'Structured bridal after-party set', 'method' => FulfilmentMethod::TerminalDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 4, 'status' => CustomRequestStatus::Ready, 'outfit' => 'Wine lace engagement gown', 'method' => FulfilmentMethod::Pickup],

        ['customer' => 'shopper3@fashionhub.test', 'designer' => 5, 'status' => CustomRequestStatus::Submitted, 'outfit' => 'Relaxed hand-dyed linen set', 'method' => FulfilmentMethod::LocalDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 5, 'status' => CustomRequestStatus::Reviewing, 'outfit' => 'Silk-lined statement kaftan', 'method' => FulfilmentMethod::Pickup],
        ['customer' => 'shopper2@fashionhub.test', 'designer' => 5, 'status' => CustomRequestStatus::QuoteSent, 'outfit' => 'Tailored corporate Ankara set', 'method' => FulfilmentMethod::CourierDelivery],
        ['customer' => 'you@fashionhub.test', 'designer' => 5, 'status' => CustomRequestStatus::AwaitingDeliveryQuote, 'outfit' => 'Ivory bridal after-party jumpsuit', 'method' => FulfilmentMethod::TerminalDelivery],
        ['customer' => 'shopper3@fashionhub.test', 'designer' => 5, 'status' => CustomRequestStatus::Confirmed, 'outfit' => 'Contemporary groom reception suit', 'method' => FulfilmentMethod::CourierDelivery],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->removePreviousDemoData();
            $designers = $this->designers();
            $customers = $this->customers();
            $profiles = $this->measurementProfiles($customers);

            $this->markMadeToOrderProducts($designers);
            $this->preparePrivateDemoImage();

            foreach (self::SCENARIOS as $index => $scenario) {
                $customer = $customers[$scenario['customer']];
                $designer = $designers[$scenario['designer']];
                $customRequest = $this->customRequest($index + 1, $scenario, $customer, $designer, $profiles[$customer->email]);
                $this->populateScenario($customRequest, $index + 1);
            }

            $this->cancellationCases();
        });
    }

    private function removePreviousDemoData(): void
    {
        Order::query()->where('order_number', 'like', 'ASX-CUSTOM-DEMO-%')->delete();
        CustomRequest::query()->where('reference', 'like', 'ASX-DEMO-CUS-%')->delete();
    }

    /** @return array<int, DesignerProfile> */
    private function designers(): array
    {
        $profiles = DesignerProfile::query()
            ->where('slug', 'like', 'demo-%')
            ->with('user')
            ->orderBy('id')
            ->get();

        if ($profiles->count() !== 5) {
            throw new RuntimeException('Run MarketplaceDemoSeeder before CustomOrderDemoSeeder.');
        }

        return $profiles->values()->mapWithKeys(
            fn (DesignerProfile $profile, int $index): array => [$index + 1 => $profile],
        )->all();
    }

    /** @return array<string, User> */
    private function customers(): array
    {
        $customers = User::query()
            ->whereIn('email', ['you@fashionhub.test', 'shopper2@fashionhub.test', 'shopper3@fashionhub.test'])
            ->get()
            ->keyBy('email');

        if ($customers->count() !== 3) {
            throw new RuntimeException('The three marketplace demo shoppers are required.');
        }

        return $customers->all();
    }

    /**
     * @param  array<string, User>  $customers
     * @return array<string, MeasurementProfile>
     */
    private function measurementProfiles(array $customers): array
    {
        $profiles = [];
        $measurements = [
            'you@fashionhub.test' => ['chest' => 40, 'waist' => 34, 'hips' => 41, 'shoulder' => 18, 'sleeve' => 25, 'inseam' => 32, 'full_length' => 59],
            'shopper2@fashionhub.test' => ['chest' => 36, 'waist' => 29, 'hips' => 40, 'shoulder' => 15, 'sleeve' => 23, 'inseam' => 30, 'full_length' => 57],
            'shopper3@fashionhub.test' => ['chest' => 42, 'waist' => 36, 'hips' => 43, 'shoulder' => 19, 'sleeve' => 26, 'inseam' => 33, 'full_length' => 61],
        ];

        foreach ($customers as $email => $customer) {
            $customer->measurementProfiles()->update(['is_default' => false]);
            $profiles[$email] = $customer->measurementProfiles()->updateOrCreate(
                ['name' => 'Complete custom-wear profile'],
                ['unit' => 'inches', 'measurements' => $measurements[$email], 'notes' => 'Allow comfortable movement and confirm all critical measurements before cutting.', 'is_default' => true],
            );
        }

        return $profiles;
    }

    /** @param array<int, DesignerProfile> $designers */
    private function markMadeToOrderProducts(array $designers): void
    {
        foreach ($designers as $designer) {
            $products = $designer->products()->orderBy('id')->get();
            $products->get(7)?->update(['type' => ProductType::MadeToOrder, 'production_days' => 12]);
            $products->get(9)?->update(['type' => ProductType::MadeToOrder, 'production_days' => 18]);
        }
    }

    private function preparePrivateDemoImage(): void
    {
        $source = Storage::disk('public')->get('products/demo/adire-wrap-dress.jpg');
        Storage::disk('local')->put('custom-requests/demo/reference.jpg', $source);
        Storage::disk('local')->put('custom-requests/demo/progress.jpg', $source);
    }

    /**
     * @param  array{customer: string, designer: int, status: CustomRequestStatus, outfit: string, method: FulfilmentMethod}  $scenario
     */
    private function customRequest(
        int $sequence,
        array $scenario,
        User $customer,
        DesignerProfile $designer,
        MeasurementProfile $measurementProfile,
    ): CustomRequest {
        $submittedAt = now()->subDays(30 - $sequence);
        $customRequest = CustomRequest::query()->create([
            'user_id' => $customer->id,
            'designer_profile_id' => $designer->id,
            'measurement_profile_id' => $measurementProfile->id,
            'reference' => 'ASX-DEMO-CUS-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            'status' => $scenario['status'],
            'outfit_type' => $scenario['outfit'],
            'description' => "Create a made-to-measure {$scenario['outfit']} with a refined Nigerian silhouette, excellent internal finishing and enough ease for the occasion.",
            'occasion' => $sequence % 2 === 0 ? 'Wedding celebration' : 'Special event',
            'desired_date' => $sequence === 4 ? now()->addDays(2) : now()->addDays(24 + $sequence),
            'color' => ['Emerald', 'Wine', 'Midnight blue', 'Gold', 'Ivory'][$sequence % 5],
            'fabric_source' => $sequence % 3 === 0 ? FabricSource::Customer : FabricSource::Designer,
            'fabric_details' => 'Use a breathable premium fabric and send a swatch or photo before cutting.',
            'quantity' => $sequence % 4 === 0 ? 2 : 1,
            'budget_min_minor' => 8_000_000 + ($sequence * 500_000),
            'budget_max_minor' => 14_000_000 + ($sequence * 750_000),
            'fulfilment_method' => $scenario['method'],
            'contact_name' => $customer->name,
            'contact_email' => $customer->email,
            'contact_phone' => $customer->phone,
            'address_line_one' => $scenario['method'] === FulfilmentMethod::Pickup ? null : '24 Demo Crescent',
            'city' => $scenario['method'] === FulfilmentMethod::Pickup ? null : 'Ile-Ife',
            'state' => $scenario['method'] === FulfilmentMethod::Pickup ? null : 'Osun',
            'delivery_instructions' => $scenario['method'] === FulfilmentMethod::Pickup ? null : 'Call before dispatch and share the tracking or waybill number.',
            'customer_note' => 'Please confirm the design details and final timeline in the conversation.',
            'measurement_snapshot' => ['unit' => $measurementProfile->unit, 'measurements' => $measurementProfile->measurements, 'notes' => $measurementProfile->notes],
            'submitted_at' => $submittedAt,
            'quoted_at' => $sequence >= 3 ? $submittedAt->copy()->addDay() : null,
            'accepted_at' => $sequence >= 5 ? $submittedAt->copy()->addDays(2) : null,
            'created_at' => $submittedAt,
            'updated_at' => $submittedAt,
        ]);

        $customRequest->attachments()->create([
            'uploaded_by_user_id' => $customer->id,
            'kind' => 'reference',
            'path' => 'custom-requests/demo/reference.jpg',
            'original_name' => 'custom-wear-inspiration.jpg',
            'mime' => 'image/jpeg',
            'size' => Storage::disk('local')->size('custom-requests/demo/reference.jpg'),
            'created_at' => $submittedAt,
        ]);
        $customRequest->messages()->create([
            'user_id' => $customer->id,
            'body' => 'I have attached my inspiration and complete measurements. Please confirm any detail before preparing the quote.',
            'created_at' => $submittedAt,
        ]);

        return $customRequest;
    }

    private function populateScenario(CustomRequest $customRequest, int $sequence): void
    {
        if ($customRequest->status === CustomRequestStatus::Submitted) {
            return;
        }

        if ($customRequest->status === CustomRequestStatus::Reviewing) {
            $this->designerReply($customRequest, 'Your brief is clear. I am checking fabric availability before sending the quotation.');

            return;
        }

        $quoteStatus = $customRequest->status === CustomRequestStatus::ChangesRequested
            ? CustomQuoteStatus::Superseded
            : ($customRequest->status === CustomRequestStatus::QuoteSent ? CustomQuoteStatus::Sent : CustomQuoteStatus::Accepted);
        $quote = $this->quote($customRequest, $sequence, $quoteStatus);

        if ($customRequest->status === CustomRequestStatus::ChangesRequested) {
            $customRequest->messages()->create([
                'user_id' => $customRequest->user_id,
                'body' => 'Please revise the quote with less embroidery and a lighter fabric option.',
            ]);

            return;
        }

        if ($customRequest->status === CustomRequestStatus::QuoteSent) {
            $this->designerReply($customRequest, 'Your itemised quotation is ready. You can accept it or request a revision.');

            return;
        }

        $designerOrder = $this->linkedOrder($customRequest, $quote, $sequence);
        $customRequest->update([
            'accepted_quote_id' => $quote->id,
            'designer_order_id' => $designerOrder->id,
        ]);

        if (in_array($customRequest->status, [CustomRequestStatus::InProduction, CustomRequestStatus::Fitting, CustomRequestStatus::Ready, CustomRequestStatus::Completed], true)) {
            $this->productionHistory($customRequest);
        }

        if ($customRequest->status === CustomRequestStatus::Fitting) {
            $isRescheduleScenario = $sequence === 19;
            $customRequest->fittingAppointments()->create([
                'proposed_by_user_id' => $customRequest->designerProfile->user_id,
                'scheduled_at' => $isRescheduleScenario ? now()->addDays(3)->setTime(11, 0) : now()->addHours(18),
                'requested_scheduled_at' => $isRescheduleScenario ? now()->addDays(5)->setTime(14, 0) : null,
                'mode' => 'in_person',
                'address' => $customRequest->designerProfile->pickup_address,
                'instructions' => 'Please wear suitable undergarments and arrive ten minutes early.',
                'response_note' => $isRescheduleScenario ? 'I will be travelling on the original date. The afternoon two days later will work well.' : null,
                'status' => $isRescheduleScenario ? FittingStatus::RescheduleRequested : FittingStatus::Accepted,
                'responded_at' => now()->subHour(),
            ]);
        }

        if (in_array($customRequest->status, [CustomRequestStatus::Ready, CustomRequestStatus::Completed], true)) {
            $customRequest->productionUpdates()->create([
                'user_id' => $customRequest->designerProfile->user_id,
                'stage' => ProductionStage::Ready,
                'message' => 'Final quality checks are complete and the custom piece is ready.',
                'image_path' => 'custom-requests/demo/progress.jpg',
                'image_original_name' => 'completed-custom-wear.jpg',
                'image_mime' => 'image/jpeg',
            ]);
        }
    }

    private function designerReply(CustomRequest $customRequest, string $body): void
    {
        $customRequest->messages()->create([
            'user_id' => $customRequest->designerProfile->user_id,
            'body' => $body,
        ]);
    }

    private function quote(CustomRequest $customRequest, int $sequence, CustomQuoteStatus $status): CustomQuote
    {
        $designFee = 7_500_000 + ($sequence * 400_000);
        $fabricFee = 2_500_000 + ($sequence * 250_000);

        return $customRequest->quotes()->create([
            'designer_profile_id' => $customRequest->designer_profile_id,
            'version' => 1,
            'status' => $status,
            'line_items' => [
                ['description' => 'Design, tailoring and finishing', 'amount_minor' => $designFee],
                ['description' => 'Fabric and embellishment allowance', 'amount_minor' => $fabricFee],
            ],
            'subtotal_minor' => $designFee + $fabricFee,
            'production_days' => 10 + $sequence,
            'expected_completion_date' => now()->addDays(14 + $sequence),
            'expires_at' => match (true) {
                $status === CustomQuoteStatus::Superseded => now()->subDay(),
                $status === CustomQuoteStatus::Sent && $sequence === 2 => now()->addHours(18),
                $status === CustomQuoteStatus::Sent && $sequence === 12 => now()->subHour(),
                default => now()->addDays(7),
            },
            'notes' => 'Includes one fitting and one minor adjustment. Delivery is priced separately where applicable.',
            'accepted_at' => $status === CustomQuoteStatus::Accepted ? now()->subDays(4) : null,
        ]);
    }

    private function linkedOrder(CustomRequest $customRequest, CustomQuote $quote, int $sequence): DesignerOrder
    {
        $isAwaitingDelivery = $customRequest->status === CustomRequestStatus::AwaitingDeliveryQuote;
        $isAwaitingPayment = $customRequest->status === CustomRequestStatus::AwaitingPayment;
        $isCompleted = $customRequest->status === CustomRequestStatus::Completed;
        $isPaid = ! $isAwaitingDelivery && ! $isAwaitingPayment;
        $orderStatus = match (true) {
            $isAwaitingDelivery => OrderStatus::AwaitingDeliveryQuote,
            $isAwaitingPayment => OrderStatus::AwaitingPayment,
            $customRequest->status === CustomRequestStatus::Confirmed => OrderStatus::Confirmed,
            $isCompleted => OrderStatus::Delivered,
            default => OrderStatus::Processing,
        };
        $placedAt = $customRequest->submitted_at->addDays(2);
        $orderNumber = 'ASX-CUSTOM-DEMO-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        $order = Order::query()->create([
            'user_id' => $customRequest->user_id,
            'order_number' => $orderNumber,
            'status' => $orderStatus,
            'payment_status' => $isPaid ? PaymentStatus::Paid : PaymentStatus::Pending,
            'currency' => 'NGN',
            'subtotal_minor' => $quote->subtotal_minor,
            'delivery_fee_minor' => 0,
            'total_minor' => $quote->subtotal_minor,
            'contact_name' => $customRequest->contact_name,
            'contact_email' => $customRequest->contact_email,
            'contact_phone' => $customRequest->contact_phone,
            'address_line_one' => $customRequest->address_line_one,
            'city' => $customRequest->city,
            'state' => $customRequest->state,
            'delivery_instructions' => $customRequest->delivery_instructions,
            'customer_note' => $customRequest->customer_note,
            'placed_at' => $placedAt,
        ]);
        $designerOrder = $order->designerOrders()->create([
            'designer_profile_id' => $customRequest->designer_profile_id,
            'reference' => $orderNumber.'-01',
            'designer_brand_name' => $customRequest->designerProfile->brand_name,
            'status' => $orderStatus,
            'fulfilment_method' => $customRequest->fulfilment_method,
            'subtotal_minor' => $quote->subtotal_minor,
            'delivery_fee_minor' => 0,
            'total_minor' => $quote->subtotal_minor,
            'pickup_address' => $customRequest->fulfilment_method === FulfilmentMethod::Pickup ? $customRequest->designerProfile->pickup_address : null,
            'confirmed_at' => $isPaid ? $placedAt->copy()->addHour() : null,
            'processing_at' => $orderStatus === OrderStatus::Processing || $isCompleted ? $placedAt->copy()->addHours(3) : null,
            'ready_for_pickup_at' => $isCompleted ? $placedAt->copy()->addDays(5) : null,
            'delivered_at' => $isCompleted ? $placedAt->copy()->addDays(6) : null,
        ]);
        $designerOrder->items()->create([
            'product_name' => $customRequest->quantity.' × '.$customRequest->outfit_type,
            'designer_brand_name' => $customRequest->designerProfile->brand_name,
            'sku' => $customRequest->reference,
            'size' => 'Custom',
            'color_name' => $customRequest->color ?: 'As agreed',
            'unit_price_minor' => $quote->subtotal_minor,
            'quantity' => 1,
            'line_total_minor' => $quote->subtotal_minor,
        ]);

        if ($customRequest->fulfilment_method->requiresQuote()) {
            $designerOrder->deliveryQuote()->create([
                'status' => $isAwaitingDelivery ? DeliveryQuoteStatus::Requested : DeliveryQuoteStatus::Accepted,
                'fulfilment_method' => $customRequest->fulfilment_method,
                'origin_state' => $customRequest->designerProfile->state,
                'origin_city' => $customRequest->designerProfile->city,
                'destination_state' => $customRequest->state,
                'destination_city' => $customRequest->city,
                'provider_name' => $isAwaitingDelivery ? null : 'GIG Logistics',
                'service_name' => $isAwaitingDelivery ? null : $customRequest->fulfilment_method->label(),
                'delivery_fee_minor' => 0,
                'packaging_fee_minor' => 0,
                'total_fee_minor' => 0,
                'estimated_min_days' => $isAwaitingDelivery ? null : 2,
                'estimated_max_days' => $isAwaitingDelivery ? null : 5,
                'revision' => $isAwaitingDelivery ? 0 : 1,
                'expires_at' => $isAwaitingDelivery ? null : now()->addDays(7),
                'quoted_at' => $isAwaitingDelivery ? null : now()->subDays(4),
                'accepted_at' => $isAwaitingDelivery ? null : now()->subDays(3),
            ]);
        }

        if ($isPaid) {
            $order->paymentTransactions()->create([
                'provider' => 'paystack',
                'reference' => 'ASX-CUSTOM-PAY-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'status' => PaymentTransactionStatus::Successful,
                'amount_minor' => $order->total_minor,
                'currency' => 'NGN',
                'payer_email' => $customRequest->contact_email,
                'provider_transaction_id' => 120_000 + $sequence,
                'gateway_response' => 'Successful custom-order demo payment',
                'initialized_at' => $placedAt,
                'paid_at' => $placedAt->copy()->addMinutes(20),
                'verified_at' => $placedAt->copy()->addMinutes(21),
            ]);
        }

        if ($isCompleted) {
            $code = '840'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $designerOrder->fulfilment()->create([
                'confirmation_code' => $code,
                'confirmation_code_hash' => Hash::make($code),
                'confirmed_by_user_id' => $customRequest->user_id,
                'confirmation_method' => FulfilmentConfirmationMethod::CustomerAccount,
                'ready_for_pickup_at' => $placedAt->copy()->addDays(5),
                'confirmed_at' => $placedAt->copy()->addDays(6),
            ]);
        }

        return $designerOrder;
    }

    private function productionHistory(CustomRequest $customRequest): void
    {
        foreach ([
            [ProductionStage::FabricConfirmed, 'The fabric and final design details have been confirmed.'],
            [ProductionStage::Cutting, 'Pattern drafting is complete and the fabric has been cut.'],
            [ProductionStage::Sewing, 'Construction is in progress and the main silhouette is taking shape.'],
        ] as [$stage, $message]) {
            $customRequest->productionUpdates()->create([
                'user_id' => $customRequest->designerProfile->user_id,
                'stage' => $stage,
                'message' => $message,
                'image_path' => $stage === ProductionStage::Sewing ? 'custom-requests/demo/progress.jpg' : null,
                'image_original_name' => $stage === ProductionStage::Sewing ? 'sewing-progress.jpg' : null,
                'image_mime' => $stage === ProductionStage::Sewing ? 'image/jpeg' : null,
            ]);
        }
    }

    private function cancellationCases(): void
    {
        $fullRefundRequest = CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0008')->with(['designerOrder.order'])->firstOrFail();
        $manualReviewRequest = CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0014')->with(['designerOrder.order'])->firstOrFail();
        $designerCancellation = CustomRequest::query()->where('reference', 'ASX-DEMO-CUS-0025')->with(['designerOrder.order', 'designerProfile'])->firstOrFail();

        OrderCancellationRequest::query()->create([
            'order_id' => $fullRefundRequest->designerOrder->order_id,
            'designer_order_id' => $fullRefundRequest->designer_order_id,
            'requested_by_user_id' => $fullRefundRequest->user_id,
            'requester' => CancellationRequester::Customer,
            'status' => CancellationRequestStatus::PendingReview,
            'eligibility' => CancellationEligibility::FullRefund,
            'reason' => 'The event was cancelled before production started, so the customer requested a full refund review.',
            'refund_amount_minor' => $fullRefundRequest->designerOrder->total_minor,
        ]);
        OrderCancellationRequest::query()->create([
            'order_id' => $manualReviewRequest->designerOrder->order_id,
            'designer_order_id' => $manualReviewRequest->designer_order_id,
            'requested_by_user_id' => $manualReviewRequest->user_id,
            'requester' => CancellationRequester::Customer,
            'status' => CancellationRequestStatus::PendingReview,
            'eligibility' => CancellationEligibility::ManualReview,
            'reason' => 'Production is underway. Review fabric commitments and completed tailoring before deciding the refund amount.',
        ]);
        OrderCancellationRequest::query()->create([
            'order_id' => $designerCancellation->designerOrder->order_id,
            'designer_order_id' => $designerCancellation->designer_order_id,
            'requested_by_user_id' => $designerCancellation->designerProfile->user_id,
            'reviewed_by_user_id' => $designerCancellation->designerProfile->user_id,
            'requester' => CancellationRequester::Designer,
            'status' => CancellationRequestStatus::RefundPending,
            'eligibility' => CancellationEligibility::FullRefund,
            'reason' => 'The designer could not source the agreed fabric and cancelled the commission.',
            'refund_amount_minor' => $designerCancellation->designerOrder->total_minor,
            'reviewed_at' => now(),
        ]);
        $designerCancellation->designerOrder->update([
            'status' => OrderStatus::Cancelled,
            'cancellation_reason' => 'The designer could not source the agreed fabric and cancelled the commission.',
            'cancelled_at' => now(),
        ]);
        $designerCancellation->designerOrder->order->update(['status' => OrderStatus::Cancelled]);
        $designerCancellation->update(['status' => CustomRequestStatus::Cancelled]);
    }
}
