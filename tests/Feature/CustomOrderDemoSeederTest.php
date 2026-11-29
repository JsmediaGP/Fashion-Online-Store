<?php

namespace Tests\Feature;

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

        $this->assertSame(11, $demoRequests->count());
        foreach (CustomRequestStatus::cases() as $status) {
            if (in_array($status, [CustomRequestStatus::Declined, CustomRequestStatus::Cancelled], true)) {
                continue;
            }

            $this->assertSame(1, (clone $demoRequests)->where('status', $status)->count(), $status->value);
        }
        $this->assertSame(3, MeasurementProfile::query()->where('name', 'Complete custom-wear profile')->count());
        $this->assertSame(10, Product::query()->where('type', ProductType::MadeToOrder)->count());
        $this->assertSame(9, CustomQuote::query()->count());
        $this->assertSame(7, CustomQuote::query()->where('status', CustomQuoteStatus::Accepted)->count());
        $this->assertSame(1, CustomQuote::query()->where('status', CustomQuoteStatus::Sent)->count());
        $this->assertSame(1, CustomQuote::query()->where('status', CustomQuoteStatus::Superseded)->count());
        $this->assertSame(7, $demoOrders->count());
        $this->assertSame(5, (clone $demoOrders)->where('payment_status', PaymentStatus::Paid)->count());
        $this->assertDatabaseCount('custom_request_attachments', 11);
        $this->assertDatabaseCount('custom_request_messages', 14);
        $this->assertDatabaseCount('custom_production_updates', 14);
        $this->assertSame(1, FittingAppointment::query()->count());
        Storage::disk('local')->assertExists('custom-requests/demo/reference.jpg');
        Storage::disk('local')->assertExists('custom-requests/demo/progress.jpg');

        $this->assertSame(
            [CustomRequestStatus::AwaitingPayment, CustomRequestStatus::Fitting, CustomRequestStatus::QuoteSent],
            $personalShopper->customRequests()->orderBy('status')->pluck('status')->all(),
        );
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

        $this->assertSame(11, CustomRequest::query()->where('reference', 'like', 'ASX-DEMO-CUS-%')->count());
        $this->assertSame(7, Order::query()->where('order_number', 'like', 'ASX-CUSTOM-DEMO-%')->count());
        $this->assertSame(3, MeasurementProfile::query()->where('name', 'Complete custom-wear profile')->count());
    }
}
