<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use App\Notifications\OrderDispatched;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NotificationModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_bell_opens_the_modal_and_still_links_to_the_notifications_page(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('account.overview'))
            ->assertOk()
            ->assertSee("\$flux.modal('notifications').show()", false)
            ->assertSee('View all notifications')
            ->assertSee(route('account.notifications.index'), false);
    }

    public function test_guests_do_not_receive_the_notification_modal(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('View all notifications');
    }

    public function test_modal_shows_only_the_latest_notifications_of_the_signed_in_user(): void
    {
        $customer = User::factory()->create();
        foreach (range(1, 7) as $number) {
            $this->travel(1)->minutes();
            $customer->notify(new OrderDispatched("FH-{$number}", "FH-{$number}-01", "Brand {$number}"));
        }
        User::factory()->create()->notify(new OrderDispatched('FH-OTHER', 'FH-OTHER-01', 'Private Label'));

        Livewire::actingAs($customer)
            ->test('notifications.modal')
            ->assertDontSee('Brand 7')
            ->dispatch('notifications-opened')
            ->assertSee('7 unread')
            ->assertSee('Brand 7')
            ->assertSee('Brand 2')
            ->assertDontSee('Brand 1 ')
            ->assertDontSee('Private Label');
    }

    public function test_opening_an_item_marks_it_read_and_goes_to_its_page(): void
    {
        $customer = User::factory()->create();
        $customer->notify(new CustomRequestUpdated('Quote ready', 'Your quote is ready.', route('account.orders.show', 'FH-1001')));
        $notification = $customer->notifications()->sole();

        Livewire::actingAs($customer)
            ->test('notifications.modal')
            ->dispatch('notifications-opened')
            ->call('open', $notification->id)
            ->assertRedirect(route('account.orders.show', 'FH-1001', false));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_mark_all_read_clears_the_badge(): void
    {
        $customer = User::factory()->create();
        $customer->notify(new OrderDispatched('FH-1', 'FH-1-01', 'Ayo Stitches'));

        Livewire::actingAs($customer)->test('notifications.badge')->assertSee('unread notifications');
        Livewire::actingAs($customer)
            ->test('notifications.modal')
            ->dispatch('notifications-opened')
            ->call('markAllRead')
            ->assertDispatched('notifications-changed')
            ->assertDontSee('Mark all as read');
        Livewire::actingAs($customer)->test('notifications.badge')->assertDontSee('unread notifications');
    }

    public function test_user_cannot_open_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $owner->notify(new OrderDispatched('FH-1', 'FH-1-01', 'Ayo Stitches'));
        $notification = $owner->notifications()->sole();

        Livewire::actingAs(User::factory()->create())
            ->test('notifications.modal')
            ->call('open', $notification->id)
            ->assertNotFound();

        $this->assertNull($notification->refresh()->read_at);
    }

    #[TestWith(['https://evil.example/steal'])]
    #[TestWith(['//evil.example/steal'])]
    #[TestWith(['http://localhost:8000.evil.example/steal'])]
    public function test_links_outside_the_application_fall_back_to_the_notifications_page(string $url): void
    {
        $customer = User::factory()->create();
        $customer->notify(new CustomRequestUpdated('Update', 'Something changed.', $url));

        $this->actingAs($customer)
            ->post(route('account.notifications.open', $customer->notifications()->sole()->id))
            ->assertRedirect(route('account.notifications.index'));
    }
}
