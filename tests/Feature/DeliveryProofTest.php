<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CancellationRequestStatus;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\DeliveryUpdated;
use App\Services\DesignerFinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DeliveryProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_order_confirms_itself_when_the_customer_does_not_dispute_the_delivery_proof(): void
    {
        [$customer, $profile, $order, $designerOrder] = $this->shippedOrder();
        Notification::fake();
        $this->actingAs($profile->user)->get(route('designer.orders.show', $designerOrder->reference))->assertSee('Mark as delivered with proof');

        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-proof.store', $designerOrder->reference), ['delivery_proof' => UploadedFile::fake()->image('handover.jpg')])
            ->assertSessionHasNoErrors();
        $this->actingAs($profile->user)->get(route('designer.orders.show', $designerOrder->reference))->assertSee('It is confirmed automatically on');

        $fulfilment = $designerOrder->fulfilment()->sole();
        Storage::disk('local')->assertExists($fulfilment->delivery_proof_path);
        Notification::assertSentTo($customer, DeliveryUpdated::class, fn (DeliveryUpdated $notification): bool => $notification->heading === 'Has your order arrived?');
        $this->actingAs($customer)->get(route('account.orders.show', $order->order_number))->assertSee('The designer says this order was delivered')->assertSee('I have not received it');

        $this->travel(71)->hours();
        $this->artisan('orders:confirm-deliveries')->assertSuccessful();
        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);

        $this->travel(2)->hours();
        $this->artisan('orders:confirm-deliveries')->assertSuccessful();

        $designerOrder->refresh();
        $this->assertSame(OrderStatus::Delivered, $designerOrder->status);
        $this->assertSame(PayoutStatus::Holding, $designerOrder->payout_status);
        $this->assertSame(FulfilmentConfirmationMethod::DeliveryProof, $fulfilment->refresh()->confirmation_method);
        Notification::assertSentTo($customer, DeliveryUpdated::class, fn (DeliveryUpdated $notification): bool => $notification->heading === 'Your order was confirmed as delivered');
    }

    public function test_proof_is_refused_for_an_order_that_is_not_on_its_way_or_already_has_proof(): void
    {
        [, $profile, , $designerOrder] = $this->shippedOrder(OrderStatus::Processing);

        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-proof.store', $designerOrder->reference), ['delivery_proof' => UploadedFile::fake()->image('handover.jpg')])
            ->assertSessionHasErrors('delivery_proof');

        [, $profile, , $shippedOrder] = $this->shippedOrder(claimed: true);

        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-proof.store', $shippedOrder->reference), ['delivery_proof' => UploadedFile::fake()->image('again.jpg')])
            ->assertSessionHasErrors('delivery_proof');
        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-proof.store', $shippedOrder->reference), [])
            ->assertSessionHasErrors(['delivery_proof' => 'Upload a photo or receipt showing the order was delivered.']);
    }

    public function test_customer_saying_it_has_not_arrived_stops_the_automatic_confirmation_and_alerts_the_team(): void
    {
        [$customer, $profile, $order, $designerOrder] = $this->shippedOrder(claimed: true);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        Notification::fake();

        $this->actingAs($customer)
            ->post(route('account.orders.not-received.store', [$order->order_number, $designerOrder->reference]), ['not_received_note' => 'No rider came and nothing is at the park.'])
            ->assertSessionHasNoErrors();

        $this->travel(4)->days();
        $this->artisan('orders:confirm-deliveries')->assertSuccessful();

        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
        Notification::assertSentTo([$profile->user, $staff], DeliveryUpdated::class);
        $this->assertDatabaseHas('audit_logs', ['event' => 'delivery.not_received', 'actor_id' => $customer->id]);
    }

    public function test_only_the_customer_can_report_a_missing_order_and_only_while_proof_is_waiting(): void
    {
        [$customer, , $order, $designerOrder] = $this->shippedOrder();
        $data = ['not_received_note' => 'No rider came and nothing is at the park.'];

        $this->actingAs($customer)
            ->post(route('account.orders.not-received.store', [$order->order_number, $designerOrder->reference]), $data)
            ->assertSessionHasErrors('not_received_note');

        $designerOrder->fulfilment()->update(['delivery_claimed_at' => now()]);

        $this->actingAs(User::factory()->create())
            ->post(route('account.orders.not-received.store', [$order->order_number, $designerOrder->reference]), $data)
            ->assertNotFound();
        $this->assertNull($designerOrder->fulfilment()->sole()->not_received_at);
    }

    public function test_team_can_confirm_a_disputed_delivery(): void
    {
        [, , $order, $designerOrder] = $this->shippedOrder(claimed: true, disputed: true);
        $staff = User::factory()->create(['role' => UserRole::Staff]);

        $this->decide($staff, $order, $designerOrder, 'delivered')->assertHasNoErrors();

        $this->assertSame(OrderStatus::Delivered, $designerOrder->refresh()->status);
        $this->assertSame(FulfilmentConfirmationMethod::TeamDecision, $designerOrder->fulfilment()->sole()->confirmation_method);
    }

    public function test_team_can_ask_the_designer_to_deliver_again(): void
    {
        [, $profile, $order, $designerOrder] = $this->shippedOrder(claimed: true, disputed: true);

        $this->decide(User::factory()->create(['role' => UserRole::Staff]), $order, $designerOrder, 'redeliver')->assertHasNoErrors();

        $fulfilment = $designerOrder->fulfilment()->sole();
        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
        $this->assertNull($fulfilment->delivery_claimed_at);
        $this->assertNull($fulfilment->not_received_at);
        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-proof.store', $designerOrder->reference), ['delivery_proof' => UploadedFile::fake()->image('second-try.jpg')])
            ->assertSessionHasNoErrors();
    }

    public function test_team_can_cancel_an_undelivered_order_and_the_designer_pays_the_platform_fee(): void
    {
        [, $profile, $order, $designerOrder] = $this->shippedOrder(claimed: true, disputed: true);
        $stock = $designerOrder->items()->sole()->variant->stock_quantity;

        $this->decide(User::factory()->create(['role' => UserRole::Staff]), $order, $designerOrder, 'cancel')->assertHasNoErrors();

        $case = $designerOrder->cancellationRequests()->sole();
        $this->assertSame(OrderStatus::Cancelled, $designerOrder->refresh()->status);
        $this->assertSame(CancellationRequestStatus::RefundPending, $case->status);
        $this->assertSame([$designerOrder->total_minor, $order->platform_fee_minor], [$case->refund_amount_minor, $case->platform_fee_refund_minor]);
        $this->assertSame(-$order->platform_fee_minor, app(DesignerFinanceService::class)->balance($profile));
        $this->assertSame($stock, $designerOrder->items()->sole()->variant->refresh()->stock_quantity);
    }

    public function test_designers_and_customers_cannot_decide_a_disputed_delivery(): void
    {
        [$customer, $profile, $order, $designerOrder] = $this->shippedOrder(claimed: true, disputed: true);

        foreach ([$customer, $profile->user] as $user) {
            $this->actingAs($user)->get(route('admin.orders.show', $order->order_number))->assertForbidden();
        }

        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
    }

    public function test_delivery_proof_is_private_to_the_order(): void
    {
        [$customer, $profile, , $designerOrder] = $this->shippedOrder(claimed: true);
        $fulfilment = $designerOrder->fulfilment()->sole();

        foreach ([$customer, $profile->user, User::factory()->create(['role' => UserRole::Staff])] as $user) {
            $this->actingAs($user)->get(route('fulfilments.proof', [$fulfilment, 'kind' => 'delivery']))->assertOk();
        }

        $this->actingAs(User::factory()->create())->get(route('fulfilments.proof', [$fulfilment, 'kind' => 'delivery']))->assertNotFound();
    }

    private function decide(User $staff, Order $order, DesignerOrder $designerOrder, string $outcome): mixed
    {
        return Livewire::actingAs($staff)
            ->test('pages::admin.orders.show', ['order' => $order])
            ->set('deliveryOutcome', $outcome)
            ->set('deliveryNote', 'We called the rider and checked the park receipt.')
            ->call('resolveDelivery', $designerOrder->id);
    }

    /** @return array{User, DesignerProfile, Order, DesignerOrder} */
    private function shippedOrder(OrderStatus $status = OrderStatus::Shipped, bool $claimed = false, bool $disputed = false): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile('Ayo Stitches '.fake()->unique()->word());
        $order = Order::factory()->for($customer)->create([
            'status' => $status,
            'payment_status' => PaymentStatus::Paid,
            'subtotal_minor' => 4500000,
            'platform_fee_minor' => 225000,
            'total_minor' => 4725000,
        ]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create([
            'status' => $status,
            'fulfilment_method' => FulfilmentMethod::CourierDelivery,
            'subtotal_minor' => 4500000,
            'total_minor' => 4500000,
            'shipped_at' => $status === OrderStatus::Shipped ? now() : null,
        ]);
        $designerOrder->items()->create($this->itemFor($profile));

        if ($status === OrderStatus::Shipped) {
            Storage::disk('local')->put('fulfilment-proofs/delivered.jpg', 'proof');
            OrderFulfilment::factory()->for($designerOrder)->create([
                'delivery_proof_path' => $claimed ? 'fulfilment-proofs/delivered.jpg' : null,
                'delivery_claimed_at' => $claimed ? now() : null,
                'not_received_at' => $disputed ? now() : null,
                'not_received_note' => $disputed ? 'No rider came to my address.' : null,
            ]);
        }

        return [$customer, $profile, $order, $designerOrder->refresh()];
    }

    /** @return array<string, mixed> */
    private function itemFor(DesignerProfile $profile): array
    {
        $category = Category::query()->firstOrCreate(['slug' => 'womenswear'], ['name' => 'Womenswear', 'is_active' => true]);
        $product = Product::query()->create(['designer_profile_id' => $profile->id, 'category_id' => $category->id, 'status' => ProductStatus::Published, 'type' => ProductType::ReadyToWear, 'name' => 'Adire Wrap Dress', 'slug' => 'adire-wrap-dress-'.$profile->id, 'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton.', 'price_minor' => 4500000, 'currency' => 'NGN', 'published_at' => now()]);
        $variant = $product->variants()->create(['sku' => 'AYO-M-'.$profile->id, 'size' => 'M', 'color_name' => 'Indigo', 'stock_quantity' => 4, 'low_stock_threshold' => 1, 'is_active' => true]);

        return [
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'designer_brand_name' => $profile->brand_name,
            'sku' => $variant->sku,
            'size' => $variant->size,
            'color_name' => $variant->color_name,
            'unit_price_minor' => 4500000,
            'quantity' => 1,
            'line_total_minor' => 4500000,
        ];
    }

    private function designerProfile(string $brandName): DesignerProfile
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => $brandName,
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@designer',
        ]);

        return $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
    }
}
