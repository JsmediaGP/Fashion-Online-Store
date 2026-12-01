<?php

namespace Tests\Feature;

use App\Enums\IssueParty;
use App\Enums\IssueRemedy;
use App\Enums\IssueStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\User;
use App\Services\DesignerOrderWorkflow;
use App\Services\PlatformFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PlatformFeeTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([0, 0])]
    #[TestWith([100000, 50000])]
    #[TestWith([1000000, 50000])]
    #[TestWith([3000000, 150000])]
    #[TestWith([10000000, 500000])]
    #[TestWith([25000000, 500000])]
    public function test_fee_is_five_percent_between_the_minimum_and_maximum(int $itemsMinor, int $feeMinor): void
    {
        $this->assertSame($feeMinor, app(PlatformFee::class)->calculate($itemsMinor));
    }

    public function test_fee_is_recalculated_when_part_of_an_unpaid_order_is_cancelled(): void
    {
        $order = Order::factory()->create(['subtotal_minor' => 6000000, 'platform_fee_minor' => 300000, 'total_minor' => 6300000]);
        DesignerOrder::factory()->for($order)->create(['subtotal_minor' => 4000000, 'total_minor' => 4000000]);
        DesignerOrder::factory()->for($order)->create(['subtotal_minor' => 2000000, 'total_minor' => 2000000, 'status' => OrderStatus::Cancelled]);

        app(DesignerOrderWorkflow::class)->synchronizeUnpaidTotals($order);

        $order->refresh();
        $this->assertSame(200000, $order->platform_fee_minor);
        $this->assertSame(4200000, $order->total_minor);
    }

    public function test_fee_is_shared_between_designers_by_item_value(): void
    {
        $order = Order::factory()->create(['subtotal_minor' => 6000000, 'platform_fee_minor' => 300000]);
        $designerOrder = DesignerOrder::factory()->for($order)->create(['subtotal_minor' => 4000000]);

        $this->assertSame(200000, app(PlatformFee::class)->shareFor($designerOrder));
        $this->assertSame(50000, app(PlatformFee::class)->shareFor($designerOrder, 1000000));
    }

    public function test_fee_is_refunded_to_the_customer_but_not_charged_to_the_designer(): void
    {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'subtotal_minor' => 4500000, 'platform_fee_minor' => 225000, 'total_minor' => 4725000]);
        $designerOrder = DesignerOrder::factory()->for($order)->create(['status' => OrderStatus::Delivered, 'subtotal_minor' => 4500000, 'total_minor' => 4500000]);
        $issue = OrderIssue::factory()->for($designerOrder)->create(['status' => IssueStatus::RefundPending, 'remedy' => IssueRemedy::Refund, 'responsible_party' => IssueParty::Designer, 'refund_amount_minor' => 4500000, 'platform_fee_refund_minor' => 225000]);

        $this->assertSame(4725000, $issue->amountDueMinor());
        $this->actingAs(User::factory()->administrator()->create())->post(route('issues.refund', $issue), ['refund_reference' => 'RF-1'])->assertSessionHasNoErrors();

        $this->assertSame(4500000, $designerOrder->refresh()->payout_deduction_minor);
        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
    }
}
