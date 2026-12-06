<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PayoutStatus;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\Order;
use App\Models\OrderFulfilment;
use App\Models\OrderItem;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Notifications\ReportWindowClosing;
use App\Services\OrderFulfilmentService;
use App\Services\ReportWindowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReportWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirming_delivery_starts_the_report_period_and_holds_the_payout(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        [$customer, , $designerOrder] = $this->deliveredOrder();
        $designerOrder->update(['status' => OrderStatus::Shipped, 'delivered_at' => null, 'report_window_ends_at' => null, 'payout_status' => null]);
        OrderFulfilment::factory()->for($designerOrder)->create();

        app(OrderFulfilmentService::class)->confirmByCustomer($designerOrder, $customer);

        $designerOrder->refresh();
        $this->assertSame('2026-12-02 10:00:00', $designerOrder->report_window_ends_at->format('Y-m-d H:i:s'));
        $this->assertSame(PayoutStatus::Holding, $designerOrder->payout_status);
    }

    #[TestWith([false, '2026-12-02 10:00:00'])]
    #[TestWith([true, '2026-12-03 10:00:00'])]
    public function test_ready_to_wear_has_24_hours_and_custom_orders_have_48(bool $custom, string $endsAt): void
    {
        $this->travelTo('2026-12-01 10:00:00');

        [, , $designerOrder] = $this->deliveredOrder(custom: $custom);

        $this->assertSame($endsAt, $designerOrder->report_window_ends_at->format('Y-m-d H:i:s'));
    }

    public function test_customer_is_reminded_once_in_the_last_six_hours(): void
    {
        [$customer] = $this->deliveredOrder();
        Notification::fake();

        $this->travel(17)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();
        Notification::assertNothingSent();

        $this->travel(2)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();
        $this->artisan('orders:process-issues')->assertSuccessful();

        Notification::assertSentToTimes($customer, ReportWindowClosing::class, 1);
    }

    public function test_payout_becomes_ready_when_nothing_is_reported(): void
    {
        [$customer, , $designerOrder] = $this->deliveredOrder();

        $this->travel(23)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();
        $this->assertSame(PayoutStatus::Holding, $designerOrder->refresh()->payout_status);

        $this->travel(2)->hours();
        $this->artisan('orders:process-issues')->assertSuccessful();

        $this->assertSame(PayoutStatus::Eligible, $designerOrder->refresh()->payout_status);
        $this->assertNotNull($designerOrder->payout_eligible_at);
        $this->assertSame(4850000, $designerOrder->payoutAmountMinor());
        $this->actingAs($customer)->get(route('account.issues.create', $designerOrder->reference))->assertOk()->assertSee('you can now only report a faulty or badly made item');

        $this->travel(6)->days();
        $this->actingAs($customer)->get(route('account.issues.create', $designerOrder->reference))->assertNotFound();
    }

    public function test_orders_delivered_before_this_feature_are_picked_up(): void
    {
        [, , $designerOrder] = $this->deliveredOrder();
        $designerOrder->update(['delivered_at' => now()->subDays(10), 'report_window_ends_at' => null, 'payout_status' => null]);
        Notification::fake();

        $this->artisan('orders:process-issues')->assertSuccessful();

        $this->assertSame(PayoutStatus::Eligible, $designerOrder->refresh()->payout_status);
        Notification::assertNothingSent();
    }

    /**
     * @return array{User, DesignerProfile, DesignerOrder}
     */
    private function deliveredOrder(bool $custom = false, int $deliveryFee = 350000): array
    {
        $customer = User::factory()->create();
        $profile = $this->designerProfile('Ayo Stitches '.fake()->unique()->word());
        $order = Order::factory()->for($customer)->create([
            'status' => OrderStatus::Delivered,
            'payment_status' => PaymentStatus::Paid,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => 4500000 + $deliveryFee,
        ]);
        PaymentTransaction::factory()->for($order)->create(['status' => PaymentTransactionStatus::Successful, 'amount_minor' => $order->total_minor]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create([
            'status' => OrderStatus::Delivered,
            'fulfilment_method' => FulfilmentMethod::CourierDelivery,
            'subtotal_minor' => 4500000,
            'delivery_fee_minor' => $deliveryFee,
            'total_minor' => 4500000 + $deliveryFee,
            'delivered_at' => now(),
        ]);
        OrderItem::factory()->for($designerOrder)->create();

        if ($custom) {
            CustomRequest::factory()->create(['user_id' => $customer->id, 'designer_profile_id' => $profile->id, 'designer_order_id' => $designerOrder->id]);
        }

        app(ReportWindowService::class)->start($designerOrder);

        return [$customer, $profile, $designerOrder->refresh()];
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
