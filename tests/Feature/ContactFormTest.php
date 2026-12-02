<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SupportMessage;
use App\Models\User;
use App\Notifications\SupportMessageReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_send_a_message_and_the_team_is_told(): void
    {
        Notification::fake();
        config(['marketplace.support_email' => 'help@asonex.test']);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $customer = User::factory()->create();

        $this->post(route('contact.store'), $this->data())->assertRedirect(route('contact.create'))->assertSessionHas('status');

        $message = SupportMessage::query()->sole();
        $this->assertSame('amaka@example.com', $message->email);
        $this->assertNull($message->user_id);
        Notification::assertSentTo($staff, SupportMessageReceived::class);
        Notification::assertNotSentTo($customer, SupportMessageReceived::class);
        Notification::assertSentTo(new AnonymousNotifiable, SupportMessageReceived::class, fn ($notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'help@asonex.test' && $channels === ['mail']);
    }

    public function test_no_email_is_sent_until_a_support_address_is_set(): void
    {
        Notification::fake();
        config(['marketplace.support_email' => null]);

        $this->post(route('contact.store'), $this->data());

        Notification::assertSentToTimes(new AnonymousNotifiable, SupportMessageReceived::class, 0);
    }

    public function test_a_signed_in_customer_is_linked_to_the_message(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('contact.create'))->assertOk()->assertSee($customer->email);
        $this->actingAs($customer)->post(route('contact.store'), $this->data());

        $this->assertSame($customer->id, SupportMessage::query()->sole()->user_id);
    }

    public function test_bad_and_robot_messages_are_refused(): void
    {
        $this->post(route('contact.store'), $this->data(['message' => 'Too short', 'topic' => 'gossip', 'email' => 'nope']))->assertSessionHasErrors(['message', 'topic', 'email']);
        $this->post(route('contact.store'), $this->data(['website' => 'http://spam.test']))->assertSessionHasErrors('website');

        $this->assertDatabaseEmpty('support_messages');
    }

    public function test_sending_is_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('contact.store'), $this->data())->assertRedirect();
        }

        $this->post(route('contact.store'), $this->data())->assertTooManyRequests();
    }

    public function test_the_team_reads_and_closes_messages(): void
    {
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        $message = SupportMessage::factory()->create(['message' => 'Where is my order FH-123? It has been a week.']);

        $this->actingAs($staff)->get(route('admin.support-messages.index'))->assertOk()->assertSee('Where is my order FH-123?');
        Livewire::actingAs($staff)->test('pages::admin.support-messages.index')->call('close', $message->id)->assertDontSee('Where is my order FH-123?')->set('show', 'closed')->assertSee('Where is my order FH-123?');

        $this->assertSame($staff->id, $message->refresh()->closed_by_user_id);
        $this->actingAs(User::factory()->create())->get(route('admin.support-messages.index'))->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function data(array $overrides = []): array
    {
        return ['name' => 'Amaka Obi', 'email' => 'Amaka@Example.com', 'topic' => 'order', 'order_reference' => 'FH-123', 'message' => 'My delivery has not arrived and I would like an update please.', ...$overrides];
    }
}
