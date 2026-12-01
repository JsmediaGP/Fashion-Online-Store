<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\FulfilmentConfirmationMethod;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\User;
use App\Notifications\OrderDeliveryConfirmed;
use App\Notifications\OrderDispatched;
use App\Notifications\OrderReadyForPickup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderFulfilmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_designer_can_record_dispatch_with_private_proof_and_customer_notification(): void
    {
        Storage::fake('local');
        Notification::fake();
        [$customer, $profile, $order, $designerOrder] = $this->paidOrder(OrderStatus::Processing);

        $this->actingAs($profile->user)
            ->post(route('designer.orders.dispatch.store', $designerOrder->reference), $this->dispatchData())
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHas('status', 'Dispatch recorded and the customer has been notified.');

        $fulfilment = $designerOrder->fulfilment()->sole();
        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
        $this->assertSame(OrderStatus::Shipped, $order->refresh()->status);
        $this->assertSame('GIG-123456', $fulfilment->tracking_reference);
        $this->assertSame('WB-09876', $fulfilment->waybill_number);
        $this->assertSame(6, strlen($fulfilment->confirmation_code));
        $this->assertNotSame($fulfilment->confirmation_code, $fulfilment->confirmation_code_hash);
        Storage::disk('local')->assertExists((string) $fulfilment->proof_path);
        Notification::assertSentTo($customer, OrderDispatched::class);
    }

    public function test_designer_cannot_dispatch_another_designers_order(): void
    {
        Storage::fake('local');
        [, , , $designerOrder] = $this->paidOrder(OrderStatus::Processing);
        $otherProfile = $this->designerProfile('Other Label');

        $this->actingAs($otherProfile->user)
            ->post(route('designer.orders.dispatch.store', $designerOrder->reference), $this->dispatchData())
            ->assertNotFound();

        $this->assertDatabaseCount('order_fulfilments', 0);
        $this->assertSame(OrderStatus::Processing, $designerOrder->refresh()->status);
    }

    public function test_pickup_ready_status_creates_handover_code_and_notifies_customer(): void
    {
        Notification::fake();
        [$customer, $profile, $order, $designerOrder] = $this->paidOrder(
            OrderStatus::Processing,
            FulfilmentMethod::Pickup,
        );

        $this->actingAs($profile->user)
            ->patch(route('designer.orders.status.update', $designerOrder->reference), [
                'status' => OrderStatus::ReadyForPickup->value,
                'fulfilment_note' => 'Bring a valid ID.',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference));

        $fulfilment = $designerOrder->fulfilment()->sole();
        $this->assertSame(OrderStatus::ReadyForPickup, $designerOrder->refresh()->status);
        $this->assertSame(OrderStatus::ReadyForPickup, $order->refresh()->status);
        $this->assertNotNull($fulfilment->ready_for_pickup_at);
        $this->assertSame(6, strlen($fulfilment->confirmation_code));
        Notification::assertSentTo($customer, OrderReadyForPickup::class);
    }

    public function test_customer_can_confirm_their_delivery_and_designer_is_notified(): void
    {
        Notification::fake();
        [$customer, $profile, $order, $designerOrder] = $this->paidOrder(OrderStatus::Shipped);
        $fulfilment = OrderFulfilment::factory()->for($designerOrder)->create();

        $this->actingAs($customer)
            ->post(route('account.orders.delivery-confirmation.store', [
                $order->order_number,
                $designerOrder->reference,
            ]))
            ->assertRedirect(route('account.orders.show', $order->order_number))
            ->assertSessionHas('status', 'Delivery confirmed. You can now rate the designer.');

        $this->assertSame(OrderStatus::Delivered, $designerOrder->refresh()->status);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
        $this->assertSame($customer->id, $fulfilment->refresh()->confirmed_by_user_id);
        $this->assertSame(FulfilmentConfirmationMethod::CustomerAccount, $fulfilment->confirmation_method);
        Notification::assertSentTo($profile->user, OrderDeliveryConfirmed::class);
    }

    public function test_wrong_handover_code_is_rejected_and_attempt_is_recorded(): void
    {
        [, $profile, , $designerOrder] = $this->paidOrder(OrderStatus::Shipped);
        $fulfilment = OrderFulfilment::factory()->for($designerOrder)->create();

        $this->actingAs($profile->user)
            ->from(route('designer.orders.show', $designerOrder->reference))
            ->post(route('designer.orders.delivery-confirmation.store', $designerOrder->reference), [
                'confirmation_code' => '999999',
            ])
            ->assertRedirect(route('designer.orders.show', $designerOrder->reference))
            ->assertSessionHasErrors(['confirmation_code' => 'The handover code is incorrect.']);

        $this->assertSame(1, $fulfilment->refresh()->confirmation_attempts);
        $this->assertSame(OrderStatus::Shipped, $designerOrder->refresh()->status);
    }

    public function test_dispatch_proof_is_available_only_to_the_customer_designer_and_team(): void
    {
        Storage::fake('local');
        [$customer, $profile, , $designerOrder] = $this->paidOrder(OrderStatus::Shipped);
        Storage::disk('local')->put('fulfilment-proofs/waybill.pdf', 'private proof');
        $fulfilment = OrderFulfilment::factory()->for($designerOrder)->create([
            'proof_path' => 'fulfilment-proofs/waybill.pdf',
            'proof_original_name' => 'waybill.pdf',
            'proof_mime' => 'application/pdf',
        ]);

        $this->actingAs($customer)->get(route('fulfilments.proof', $fulfilment))->assertOk();
        $this->actingAs($profile->user)->get(route('fulfilments.proof', $fulfilment))->assertOk();
        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))->get(route('fulfilments.proof', $fulfilment))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('fulfilments.proof', $fulfilment))->assertNotFound();
    }

    /** @return array{User, DesignerProfile, Order, DesignerOrder} */
    private function paidOrder(
        OrderStatus $status,
        FulfilmentMethod $method = FulfilmentMethod::CourierDelivery,
    ): array {
        $customer = User::factory()->create(['email' => 'customer@gmail.com']);
        $profile = $this->designerProfile('Ayo Stitches');
        $order = Order::factory()->for($customer)->create([
            'status' => $status,
            'payment_status' => PaymentStatus::Paid,
        ]);
        $designerOrder = DesignerOrder::factory()
            ->for($order)
            ->for($profile, 'designerProfile')
            ->create([
                'status' => $status,
                'fulfilment_method' => $method,
                'confirmed_at' => now(),
                'processing_at' => now(),
                'shipped_at' => $status === OrderStatus::Shipped ? now() : null,
                'ready_for_pickup_at' => $status === OrderStatus::ReadyForPickup ? now() : null,
            ]);

        return [$customer, $profile, $order, $designerOrder];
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

    /** @return array<string, mixed> */
    private function dispatchData(): array
    {
        return [
            'provider_name' => 'GIG Logistics',
            'service_name' => 'Standard delivery',
            'tracking_reference' => 'GIG-123456',
            'waybill_number' => 'WB-09876',
            'expected_delivery_at' => now()->addDays(3)->toDateString(),
            'fulfilment_note' => 'Your parcel is on its way.',
            'dispatch_proof' => UploadedFile::fake()->image('waybill.jpg'),
        ];
    }
}
