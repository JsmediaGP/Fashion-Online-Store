<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\OrderDispatched;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_and_mark_their_notifications_as_read(): void
    {
        $customer = User::factory()->create();
        $customer->notify(new OrderDispatched('FH-20261128-ABC', 'FH-20261128-ABC-01', 'Ayo Stitches'));
        $notification = $customer->notifications()->sole();

        $this->actingAs($customer)
            ->get(route('account.notifications.index'))
            ->assertOk()
            ->assertSee('Your order has been dispatched')
            ->assertSee('Ayo Stitches');

        $this->assertSame(1, $customer->unreadNotifications()->count());

        $this->actingAs($customer)
            ->post(route('account.notifications.open', $notification->id))
            ->assertRedirect(route('account.orders.show', 'FH-20261128-ABC', false));

        $this->assertSame(0, $customer->unreadNotifications()->count());

        $customer->notify(new OrderDispatched('FH-20261128-XYZ', 'FH-20261128-XYZ-01', 'Kemi Atelier'));

        $this->actingAs($customer)
            ->post(route('account.notifications.read'))
            ->assertRedirect(route('account.notifications.index'))
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $customer->unreadNotifications()->count());
    }

    public function test_user_cannot_see_another_users_notification(): void
    {
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $otherCustomer->notify(new OrderDispatched('FH-PRIVATE', 'FH-PRIVATE-01', 'Private Label'));
        $notification = $otherCustomer->notifications()->sole();

        $this->actingAs($customer)
            ->get(route('account.notifications.index'))
            ->assertOk()
            ->assertDontSee('Private Label');

        $this->actingAs($customer)
            ->post(route('account.notifications.open', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->refresh()->read_at);
    }
}
