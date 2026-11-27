<?php

namespace Tests\Feature;

use App\Models\DesignerOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('account.orders.index'))->assertRedirect(route('login'));
    }

    public function test_designer_is_redirected_from_customer_order_history(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)
            ->get(route('account.orders.index'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_customer_sees_only_their_orders(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $ownOrder = Order::factory()->for($customer)->create(['order_number' => 'FH-OWN-1001']);
        DesignerOrder::factory()->for($ownOrder)->create();
        $otherOrder = Order::factory()->for($otherCustomer)->create(['order_number' => 'FH-OTHER-2002']);

        $this->actingAs($customer)
            ->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('FH-OWN-1001')
            ->assertDontSee('FH-OTHER-2002');

        $this->assertModelExists($otherOrder);
    }

    public function test_customer_can_view_their_order_details(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create([
            'order_number' => 'FH-DETAIL-3003',
            'contact_name' => 'Ada Customer',
        ]);
        $designerOrder = DesignerOrder::factory()->for($order)->create([
            'designer_brand_name' => 'Ayo Stitches',
            'reference' => 'FH-DETAIL-3003-01',
        ]);
        OrderItem::factory()->for($designerOrder)->create([
            'product_name' => 'Adire Wrap Dress',
        ]);

        $this->actingAs($customer)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('FH-DETAIL-3003')
            ->assertSee('Ayo Stitches')
            ->assertSee('Adire Wrap Dress')
            ->assertSee('Ada Customer');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $otherOrder = Order::factory()->for($otherCustomer)->create();

        $this->actingAs($customer)
            ->get(route('account.orders.show', $otherOrder->order_number))
            ->assertNotFound();
    }
}
