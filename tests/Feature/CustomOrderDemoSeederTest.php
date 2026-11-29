<?php

namespace Tests\Feature;

use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequestStatus;
use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\FittingAppointment;
use App\Models\MeasurementProfile;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CustomOrderDemoSeeder;
use Database\Seeders\MarketplaceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomOrderDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_complete_custom_wear_scenarios_for_existing_demo_accounts(): void
    {
        Storage::fake('local');
        $this->seed(MarketplaceDemoSeeder::class);

        $this->seed(CustomOrderDemoSeeder::class);

        $personalShopper = User::query()->where('email', 'you@fashionhub.test')->firstOrFail();
        $firstDesigner = DesignerProfile::query()->where('slug', 'like', 'demo-%')->orderBy('id')->firstOrFail();
        $demoRequests = CustomRequest::query()->where('reference', 'like', 'ASX-DEMO-CUS-%');
        $demoOrders = Order::query()->where('order_number', 'like', 'ASX-CUSTOM-DEMO-%');

        $this->assertSame(25, $demoRequests->count());
        $expectedStatusCounts = [
            CustomRequestStatus::Submitted->value => 3,
            CustomRequestStatus::Reviewing->value => 3,
            CustomRequestStatus::QuoteSent->value => 3,
            CustomRequestStatus::ChangesRequested->value => 2,
            CustomRequestStatus::AwaitingDeliveryQuote->value => 2,
            CustomRequestStatus::AwaitingPayment->value => 2,
            CustomRequestStatus::Confirmed->value => 1,
            CustomRequestStatus::InProduction->value => 2,
            CustomRequestStatus::Fitting->value => 2,
            CustomRequestStatus::Ready->value => 2,
            CustomRequestStatus::Completed->value => 2,
            CustomRequestStatus::Cancelled->value => 1,
        ];

        foreach ($expectedStatusCounts as $status => $expectedCount) {
            $this->assertSame($expectedCount, (clone $demoRequests)->where('status', $status)->count(), $status);
        }
        $this->assertSame(3, MeasurementProfile::query()->where('name', 'Complete custom-wear profile')->count());
        $this->assertSame(10, Product::query()->where('type', ProductType::MadeToOrder)->count());
        $this->assertSame(19, CustomQuote::query()->count());
        $this->assertSame(14, CustomQuote::query()->where('status', CustomQuoteStatus::Accepted)->count());
        $this->assertSame(3, CustomQuote::query()->where('status', CustomQuoteStatus::Sent)->count());
        $this->assertSame(2, CustomQuote::query()->where('status', CustomQuoteStatus::Superseded)->count());
        $this->assertSame(14, $demoOrders->count());
        $this->assertSame(10, (clone $demoOrders)->where('payment_status', PaymentStatus::Paid)->count());
        $this->assertDatabaseCount('custom_request_attachments', 25);
        $this->assertDatabaseCount('custom_request_messages', 33);
        $this->assertDatabaseCount('custom_production_updates', 28);
        $this->assertSame(2, FittingAppointment::query()->count());
        $this->assertSame(3, OrderCancellationRequest::query()->count());
        $this->assertSame(2, OrderCancellationRequest::query()->where('status', CancellationRequestStatus::PendingReview)->count());
        $this->assertSame(1, OrderCancellationRequest::query()->where('status', CancellationRequestStatus::RefundPending)->count());
        $this->assertSame(1, OrderCancellationRequest::query()->where('eligibility', CancellationEligibility::ManualReview)->count());
        Storage::disk('local')->assertExists('custom-requests/demo/reference.jpg');
        Storage::disk('local')->assertExists('custom-requests/demo/progress.jpg');

        $this->assertSame(9, $personalShopper->customRequests()->count());
        $this->assertTrue($personalShopper->customRequests()->where('status', CustomRequestStatus::QuoteSent)->exists());
        $this->assertTrue($personalShopper->customRequests()->where('status', CustomRequestStatus::InProduction)->exists());
        $this->assertTrue($personalShopper->customRequests()->where('status', CustomRequestStatus::Ready)->exists());
        $this->actingAs($personalShopper)
            ->get(route('account.custom-requests.index'))
            ->assertOk()
            ->assertSee('Adire wedding guest dress')
            ->assertSee('Modern three-piece agbada');
        $this->actingAs($firstDesigner->user)
            ->get(route('designer.custom-requests.index'))
            ->assertOk()
            ->assertSee('Hand-beaded reception dress')
            ->assertSee('Corseted Ankara evening gown');
    }

    public function test_can_be_rerun_without_duplicate_custom_demo_records(): void
    {
        Storage::fake('local');
        $this->seed(MarketplaceDemoSeeder::class);
        $this->seed(CustomOrderDemoSeeder::class);

        $this->seed(CustomOrderDemoSeeder::class);

        $this->assertSame(25, CustomRequest::query()->where('reference', 'like', 'ASX-DEMO-CUS-%')->count());
        $this->assertSame(14, Order::query()->where('order_number', 'like', 'ASX-CUSTOM-DEMO-%')->count());
        $this->assertSame(3, MeasurementProfile::query()->where('name', 'Complete custom-wear profile')->count());
    }
}
