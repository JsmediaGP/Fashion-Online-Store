<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Support\CsvExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_summary_counts_only_paid_orders_in_the_period(): void
    {
        $administrator = User::factory()->administrator()->create();
        $inside = $this->paidOrder('2026-11-10', 5000000, 250000);
        $this->paidOrder('2026-10-31', 7000000, 350000);
        Order::factory()->create(['placed_at' => '2026-11-11', 'subtotal_minor' => 9900000, 'payment_status' => PaymentStatus::Pending]);

        $this->actingAs($administrator)->get(route('admin.reports.index', ['from' => '2026-11-01', 'until' => '2026-11-30']))
            ->assertOk()
            ->assertSeeInOrder(['Paid orders', '1', 'Items sold', '₦50,000.00', 'Money collected', '₦52,500.00', 'Platform fees earned', '₦2,500.00']);

        $this->assertSame($inside->order_number, Order::query()->whereBetween('placed_at', ['2026-11-01', '2026-11-30 23:59:59'])->where('payment_status', PaymentStatus::Paid)->sole()->order_number);
    }

    public function test_orders_can_be_downloaded_and_the_download_is_recorded(): void
    {
        $administrator = User::factory()->administrator()->create();
        $order = $this->paidOrder('2026-11-10', 5000000, 250000, ['contact_name' => '=HYPERLINK("http://evil.test")']);

        $response = $this->actingAs($administrator)->get(route('admin.reports.export', ['report' => 'orders', 'from' => '2026-11-01', 'until' => '2026-11-30']));

        $response->assertOk()->assertDownload('asonex-orders-2026-11-01-to-2026-11-30.csv');
        $csv = $response->streamedContent();
        $this->assertStringContainsString($order->order_number, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('50000.00', $csv);
        $this->assertSame('report.exported', AuditLog::query()->latest('id')->first()->event);
    }

    #[TestWith(['payments'])]
    #[TestWith(['refunds'])]
    #[TestWith(['payouts'])]
    public function test_every_download_works(string $report): void
    {
        $this->paidOrder('2026-11-10', 5000000, 250000);

        $this->actingAs(User::factory()->administrator()->create())->get(route('admin.reports.export', ['report' => $report, 'from' => '2026-11-01', 'until' => '2026-11-30']))->assertOk()->assertDownload();
    }

    public function test_only_administrators_can_see_reports(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);

        $this->actingAs($staff)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.reports.export', 'orders'))->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get('/admin/reports/users.csv')->assertNotFound();
    }

    public function test_odd_dates_fall_back_to_this_month(): void
    {
        $this->actingAs(User::factory()->administrator()->create())->get(route('admin.reports.index', ['from' => 'yesterday', 'until' => ['x']]))->assertOk()->assertSee(today()->startOfMonth()->format('j M Y'));
    }

    public function test_spreadsheet_formulas_are_neutralised(): void
    {
        $this->assertSame("'=1+1", CsvExport::safe('=1+1'));
        $this->assertSame("'@SUM(A1)", CsvExport::safe('@SUM(A1)'));
        $this->assertSame('Ada', CsvExport::safe('Ada'));
        $this->assertSame(12, CsvExport::safe(12));
    }

    public function test_a_designer_can_download_their_statement(): void
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Stitches', 'business_phone' => '+2348012345678', 'city' => 'Ikeja', 'state' => 'Lagos', 'years_experience' => 5,
            'categories' => ['Ready-to-wear'], 'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => null, 'instagram_handle' => null,
        ]);
        $designer = app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create())->user;

        $this->actingAs($designer)->get(route('designer.earnings.export'))->assertOk()->assertDownload();
        $this->actingAs(User::factory()->create())->get(route('designer.earnings.export'))->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function paidOrder(string $placedAt, int $subtotal, int $fee, array $attributes = []): Order
    {
        $order = Order::factory()->create(['placed_at' => $placedAt, 'payment_status' => PaymentStatus::Paid, 'subtotal_minor' => $subtotal, 'platform_fee_minor' => $fee, 'total_minor' => $subtotal + $fee, ...$attributes]);
        PaymentTransaction::factory()->for($order)->create(['status' => PaymentTransactionStatus::Successful, 'amount_minor' => $subtotal + $fee, 'paid_at' => $placedAt.' 12:00:00']);

        return $order;
    }
}
