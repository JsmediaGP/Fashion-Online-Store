<?php

namespace Tests\Feature;

use App\Enums\CancellationRequestStatus;
use App\Enums\DesignerApplicationStatus;
use App\Enums\OrderStatus;
use App\Models\DesignerApplication;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\OrderPaymentReminder;
use App\Notifications\UnpaidOrderCancelled;
use Database\Seeders\MarketplaceDemoSeeder;
use Database\Seeders\WorkflowTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTestSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_orders_reach_their_expected_outcomes(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed([MarketplaceDemoSeeder::class, WorkflowTestSeeder::class]);
        $this->assertSame(0, ProductVariant::query()->where('stock_quantity', '<', 0)->count());
        $shopper = User::query()->where('email', 'orders@fashionhub.test')->firstOrFail();
        Notification::fake();

        $this->artisan('orders:cancel-unpaid')->assertSuccessful();

        $statuses = Order::query()->whereBelongsTo($shopper)->pluck('status', 'order_number')->all();
        $this->assertEquals([
            'TEST-REMINDER' => OrderStatus::AwaitingPayment,
            'TEST-EXPIRED' => OrderStatus::Cancelled,
            'TEST-TWO-DESIGNERS' => OrderStatus::AwaitingPayment,
            'TEST-PRICE-DELIVERY' => OrderStatus::AwaitingDeliveryQuote,
            'TEST-ACCEPT-DELIVERY' => OrderStatus::AwaitingDeliveryQuote,
            'TEST-DELIVERY-EXPIRED' => OrderStatus::Cancelled,
            'TEST-PAID' => OrderStatus::Confirmed,
            'TEST-CANCEL-REVIEW' => OrderStatus::Processing,
            'TEST-LATE-PAYMENT' => OrderStatus::Cancelled,
            'TEST-REPORT' => OrderStatus::Delivered,
            'TEST-RESPOND' => OrderStatus::Delivered,
            'TEST-RETURN' => OrderStatus::Delivered,
            'TEST-DISPUTE' => OrderStatus::Delivered,
            'TEST-REFUND-DUE' => OrderStatus::Delivered,
            'TEST-PAYOUT-READY' => OrderStatus::Delivered,
            'TEST-CUSTOM-START' => OrderStatus::Confirmed,
        ], $statuses);
        Notification::assertSentToTimes($shopper, OrderPaymentReminder::class, 1);
        Notification::assertSentToTimes($shopper, UnpaidOrderCancelled::class, 2);
        $this->assertSame(1, OrderCancellationRequest::query()->where('status', CancellationRequestStatus::RefundPending)->count());
        $this->assertSame(1, DesignerApplication::query()->where('status', DesignerApplicationStatus::UnderReview)->count());
    }

    public function test_seeded_order_pages_render_for_the_shopper(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed([MarketplaceDemoSeeder::class, WorkflowTestSeeder::class]);
        $shopper = User::query()->where('email', 'orders@fashionhub.test')->firstOrFail();

        $orderNumbers = $shopper->orders()->pluck('order_number');

        $this->assertCount(16, $orderNumbers);
        foreach ($orderNumbers as $orderNumber) {
            $this->actingAs($shopper)->get(route('account.orders.show', $orderNumber))->assertOk()->assertSee($orderNumber);
        }
    }
}
