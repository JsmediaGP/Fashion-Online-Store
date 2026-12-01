<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CancellationEligibility;
use App\Enums\CancellationRequester;
use App\Enums\CancellationRequestStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderCancellationRequest;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\ProductTakenDown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, UserRole, bool}> */
    public static function adminAccess(): array
    {
        $adminOnly = ['admin.users.index', 'admin.payments.index', 'admin.audit-log.index'];
        $shared = ['admin.orders.index', 'admin.products.index'];
        $cases = [];

        foreach ([...$adminOnly, ...$shared] as $route) {
            foreach (UserRole::cases() as $role) {
                $allowed = $role === UserRole::Administrator || ($role === UserRole::Staff && in_array($route, $shared, true));
                $cases["{$role->value} opening {$route}"] = [$route, $role, $allowed];
            }
        }

        return $cases;
    }

    #[DataProvider('adminAccess')]
    public function test_admin_pages_are_limited_by_role(string $route, UserRole $role, bool $allowed): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))->get(route($route));

        $allowed ? $response->assertOk() : $response->assertForbidden();
    }

    public function test_staff_can_open_an_order_without_seeing_payment_details(): void
    {
        $order = Order::factory()->create(['order_number' => 'FH-LOOKUP-1']);
        PaymentTransaction::factory()->for($order)->create(['reference' => 'PAY-SECRET-1']);

        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('FH-LOOKUP-1')
            ->assertDontSee('PAY-SECRET-1');
        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('PAY-SECRET-1');
    }

    public function test_orders_can_be_searched_and_filtered(): void
    {
        Order::factory()->create(['order_number' => 'FH-FIND-ME', 'contact_email' => 'ada@gmail.com']);
        Order::factory()->create(['order_number' => 'FH-HIDE-ME', 'contact_email' => 'tobi@gmail.com']);

        Livewire::actingAs(User::factory()->administrator()->create())
            ->test('pages::admin.orders.index')
            ->set('search', 'ada@gmail.com')
            ->assertSee('FH-FIND-ME')
            ->assertDontSee('FH-HIDE-ME')
            ->set('search', '')
            ->set('status', 'cancelled')
            ->assertSee('No orders found');
    }

    public function test_orders_paid_twice_are_flagged(): void
    {
        $order = Order::factory()->create();
        PaymentTransaction::factory()->count(2)->for($order)->create(['status' => PaymentTransactionStatus::Successful, 'amount_minor' => 4500000]);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Paid twice')
            ->assertSee('₦90,000.00');
    }

    public function test_taken_down_product_is_hidden_and_cannot_be_republished_by_the_designer(): void
    {
        $product = $this->publishedVariant(stock: 5)->product;
        $designer = $product->designerProfile->user->refresh();
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        Notification::fake();

        Livewire::actingAs($staff)
            ->test('pages::admin.products.index')
            ->call('confirmTakedown', $product->id)
            ->set('reason', 'short')
            ->call('takeDown')
            ->assertHasErrors('reason')
            ->set('reason', 'The photos belong to another brand.')
            ->call('takeDown')
            ->assertHasNoErrors();

        $this->assertSame(ProductStatus::TakenDown, $product->refresh()->status);
        $this->get(route('products.show', $product))->assertNotFound();
        $this->actingAs($designer)->get(route('designer.products.edit', $product))->assertStatus(422);
        $this->actingAs($designer)->get(route('designer.products.index'))->assertOk()->assertSee('The photos belong to another brand.');
        Notification::assertSentTo($designer, ProductTakenDown::class);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $staff->id, 'event' => 'product.taken_down', 'auditable_id' => $product->id]);

        Livewire::actingAs($staff)->test('pages::admin.products.index')->call('restore', $product->id);

        $this->assertSame(ProductStatus::Draft, $product->refresh()->status);
        $this->assertNull($product->takedown_reason);
    }

    public function test_staff_cannot_record_a_refund(): void
    {
        $case = $this->refundCase();

        $this->actingAs(User::factory()->create(['role' => UserRole::Staff]))
            ->patch(route('admin.cancellation-requests.update', $case), ['action' => 'mark_refunded', 'refund_reference' => 'RF-1'])
            ->assertForbidden();

        $this->assertSame(CancellationRequestStatus::RefundPending, $case->refresh()->status);
    }

    public function test_refunds_are_recorded_in_the_audit_log(): void
    {
        $case = $this->refundCase();
        $administrator = User::factory()->administrator()->create(['name' => 'Ada Admin']);

        $this->actingAs($administrator)
            ->patch(route('admin.cancellation-requests.update', $case), ['action' => 'mark_refunded', 'refund_reference' => 'RF-1001'])
            ->assertSessionHasNoErrors();

        $entry = AuditLog::query()->where('event', 'cancellation.refunded')->sole();
        $this->assertSame($administrator->id, $entry->actor_id);
        $this->assertSame('RF-1001', $entry->metadata['refund_reference']);
        $this->actingAs($administrator)
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Cancellation Refunded')
            ->assertSee('Ada Admin')
            ->assertSee('₦50,000.00');
    }

    public function test_category_changes_are_recorded_in_the_audit_log(): void
    {
        Livewire::actingAs(User::factory()->administrator()->create())
            ->test('pages::admin.catalog.categories')
            ->set('name', 'Bridal wear')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('audit_logs', ['event' => 'category.created']);
    }

    private function refundCase(): OrderCancellationRequest
    {
        $order = Order::factory()->create(['total_minor' => 5000000]);
        $designerOrder = DesignerOrder::factory()->for($order)->create(['total_minor' => 5000000]);

        return OrderCancellationRequest::query()->create([
            'order_id' => $order->id,
            'designer_order_id' => $designerOrder->id,
            'requester' => CancellationRequester::Customer,
            'status' => CancellationRequestStatus::RefundPending,
            'eligibility' => CancellationEligibility::FullRefund,
            'reason' => 'The event was cancelled before production began.',
            'refund_amount_minor' => 5000000,
        ]);
    }

    private function publishedVariant(int $stock): ProductVariant
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and carefully finished occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayostitches',
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
        $profile->update([
            'is_published' => true,
            'published_at' => now(),
            'delivery_available' => true,
            'pickup_available' => true,
            'pickup_address' => '14 Fashion Street, Ikeja, Lagos',
        ]);
        $category = Category::create(['name' => 'Womenswear', 'slug' => 'womenswear', 'is_active' => true]);
        $product = Product::create([
            'designer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'status' => ProductStatus::Published,
            'type' => ProductType::ReadyToWear,
            'name' => 'Adire Wrap Dress',
            'slug' => 'adire-wrap-dress',
            'description' => 'A contemporary wrap dress cut from hand-dyed adire cotton with a soft waist tie and considered finishing.',
            'price_minor' => 4500000,
            'currency' => 'NGN',
            'published_at' => now(),
        ]);
        $product->images()->create(['path' => 'products/test/dress.jpg', 'alt_text' => 'Adire dress', 'sort_order' => 0, 'is_primary' => true]);
        $variant = $product->variants()->create([
            'sku' => 'AYO-DRESS-M-INDIGO',
            'size' => 'M',
            'color_name' => 'Indigo',
            'color_hex' => '#243b6b',
            'stock_quantity' => $stock,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ]);

        return $variant;
    }
}
