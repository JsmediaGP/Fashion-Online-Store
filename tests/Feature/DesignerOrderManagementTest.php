<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignerOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('designer.orders.index'))->assertRedirect(route('login'));
    }

    public function test_customer_is_forbidden_from_designer_orders(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('designer.orders.index'))
            ->assertForbidden();
    }

    public function test_designer_sees_only_orders_assigned_to_their_profile(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        $otherProfile = $this->designerProfile('Kemi Atelier');
        [, $ownOrder] = $this->paidOrderFor($profile, reference: 'FH-OWN-1001');
        [, $otherOrder] = $this->paidOrderFor($otherProfile, reference: 'FH-OTHER-2002');

        $this->actingAs($profile->user)
            ->get(route('designer.orders.index'))
            ->assertOk()
            ->assertSee($ownOrder->reference)
            ->assertDontSee($otherOrder->reference);
    }

    public function test_designer_cannot_view_or_update_another_designers_order(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        $otherProfile = $this->designerProfile('Kemi Atelier');
        [, $otherOrder] = $this->paidOrderFor($otherProfile);

        $this->actingAs($profile->user)
            ->get(route('designer.orders.show', $otherOrder->reference))
            ->assertNotFound();
        $this->actingAs($profile->user)
            ->patch(route('designer.orders.status.update', $otherOrder->reference), [
                'status' => OrderStatus::Processing->value,
            ])
            ->assertNotFound();

        $this->assertSame(OrderStatus::Confirmed, $otherOrder->refresh()->status);
    }

    public function test_unpaid_order_is_visible_but_cannot_enter_fulfilment(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile);
        $order->update(['payment_status' => PaymentStatus::Pending, 'status' => OrderStatus::AwaitingPayment]);
        $designerOrder->update(['status' => OrderStatus::AwaitingPayment, 'confirmed_at' => null]);

        $this->actingAs($profile->user)
            ->get(route('designer.orders.show', $designerOrder->reference))
            ->assertOk()
            ->assertSee('Payment has not been confirmed');
        $this->actingAs($profile->user)
            ->from(route('designer.orders.show', $designerOrder->reference))
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Processing->value,
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHasErrors(['status' => 'This order cannot be fulfilled until its payment is confirmed.']);

        $this->assertSame(OrderStatus::AwaitingPayment, $designerOrder->refresh()->status);
    }

    public function test_designer_can_move_confirmed_order_to_processing(): void
    {
        $this->travelTo('2026-11-27 10:30:00');
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile);

        $this->actingAs($profile->user)
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Processing->value,
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHas('status', 'Order status updated successfully.');

        $this->assertSame(OrderStatus::Processing, $designerOrder->refresh()->status);
        $this->assertSame('2026-11-27 10:30:00', $designerOrder->processing_at?->format('Y-m-d H:i:s'));
        $this->assertSame(OrderStatus::Processing, $order->refresh()->status);
    }

    public function test_delivery_order_can_be_shipped_with_customer_update(): void
    {
        Storage::fake('local');
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile, status: OrderStatus::Processing);

        $this->actingAs($profile->user)
            ->post(route('designer.orders.dispatch.store', $designerOrder->reference), [
                'provider_name' => 'GIG Logistics',
                'tracking_reference' => 'GIG-123456',
                'expected_delivery_at' => now()->addDays(3)->toDateString(),
                'fulfilment_note' => 'Your order is on its way.',
                'dispatch_proof' => UploadedFile::fake()->image('waybill.jpg'),
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $designerOrder->refresh();
        $fulfilment = $designerOrder->fulfilment()->sole();
        $this->assertSame(OrderStatus::Shipped, $designerOrder->status);
        $this->assertSame('GIG-123456', $designerOrder->tracking_reference);
        $this->assertSame('Your order is on its way.', $designerOrder->fulfilment_note);
        $this->assertNotNull($designerOrder->shipped_at);
        $this->assertSame(OrderStatus::Shipped, $order->refresh()->status);
        Storage::disk('local')->assertExists((string) $fulfilment->proof_path);
    }

    public function test_pickup_order_moves_to_ready_for_pickup_instead_of_shipped(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor(
            $profile,
            status: OrderStatus::Processing,
            fulfilmentMethod: FulfilmentMethod::Pickup,
        );

        $this->actingAs($profile->user)
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::ReadyForPickup->value,
                'fulfilment_note' => 'Bring your order confirmation when collecting.',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $designerOrder->refresh();
        $this->assertSame(OrderStatus::ReadyForPickup, $designerOrder->status);
        $this->assertNotNull($designerOrder->ready_for_pickup_at);
        $this->assertSame(OrderStatus::ReadyForPickup, $order->refresh()->status);
    }

    public function test_invalid_status_jump_is_rejected(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [, $designerOrder] = $this->paidOrderFor($profile);

        $this->actingAs($profile->user)
            ->from(route('designer.orders.show', $designerOrder->reference))
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Delivered->value,
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHasErrors(['status' => 'This order cannot move from Confirmed to Delivered.']);

        $this->assertSame(OrderStatus::Confirmed, $designerOrder->refresh()->status);
    }

    public function test_dispatched_order_can_be_completed(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile, status: OrderStatus::Shipped);
        OrderFulfilment::factory()->for($designerOrder)->create();

        $this->actingAs($profile->user)
            ->post(route('designer.orders.delivery-confirmation.store', $designerOrder->reference), [
                'confirmation_code' => '123456',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $this->assertSame(OrderStatus::Delivered, $designerOrder->refresh()->status);
        $this->assertNotNull($designerOrder->delivered_at);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
    }

    public function test_cancellation_requires_a_reason_and_updates_customer_order(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile);

        $this->actingAs($profile->user)
            ->from(route('designer.orders.show', $designerOrder->reference))
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Cancelled->value,
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHasErrors(['cancellation_reason' => 'Explain why this order is being cancelled.']);

        $this->actingAs($profile->user)
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::Cancelled->value,
                'cancellation_reason' => 'The selected fabric is no longer available.',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $designerOrder->refresh();
        $this->assertSame(OrderStatus::Cancelled, $designerOrder->status);
        $this->assertSame('The selected fabric is no longer available.', $designerOrder->cancellation_reason);
        $this->assertNotNull($designerOrder->cancelled_at);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_customer_content_is_escaped_on_designer_order_page(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');
        [$order, $designerOrder] = $this->paidOrderFor($profile);
        $order->update(['customer_note' => '<script>alert("order")</script>']);

        $this->actingAs($profile->user)
            ->get(route('designer.orders.show', $designerOrder->reference))
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert("order")</script>', false);
    }

    public function test_designer_sidebar_uses_orders_instead_of_shop(): void
    {
        $profile = $this->designerProfile('Ayo Stitches');

        $this->actingAs($profile->user)
            ->get(route('designer.studio'))
            ->assertOk()
            ->assertSee('Orders')
            ->assertDontSee('>Shop<', false);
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
            'instagram_handle' => '@'.str($brandName)->slug(''),
        ]);

        return $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
    }

    /** @return array{Order, DesignerOrder} */
    private function paidOrderFor(
        DesignerProfile $profile,
        OrderStatus $status = OrderStatus::Confirmed,
        FulfilmentMethod $fulfilmentMethod = FulfilmentMethod::Delivery,
        string $reference = 'FH-ORDER-1001-01',
    ): array {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'status' => $status,
            'payment_status' => PaymentStatus::Paid,
            'order_number' => str($reference)->beforeLast('-')->toString(),
            'contact_name' => 'Ada Customer',
        ]);
        $designerOrder = DesignerOrder::factory()
            ->for($order)
            ->for($profile, 'designerProfile')
            ->create([
                'reference' => $reference,
                'designer_brand_name' => $profile->brand_name,
                'status' => $status,
                'fulfilment_method' => $fulfilmentMethod,
                'pickup_address' => $fulfilmentMethod === FulfilmentMethod::Pickup ? '14 Fashion Street, Ikeja' : null,
                'confirmed_at' => now(),
                'processing_at' => in_array($status, [OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::ReadyForPickup, OrderStatus::Delivered], true) ? now() : null,
                'shipped_at' => $status === OrderStatus::Shipped ? now() : null,
                'ready_for_pickup_at' => $status === OrderStatus::ReadyForPickup ? now() : null,
            ]);
        OrderItem::factory()->for($designerOrder)->create();

        return [$order, $designerOrder];
    }
}
