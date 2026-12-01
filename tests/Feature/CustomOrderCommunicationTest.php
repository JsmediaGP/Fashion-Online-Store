<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\FittingStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerProfile;
use App\Models\FittingAppointment;
use App\Models\User;
use App\Notifications\CustomRequestUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomOrderCommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_request_another_fitting_time_and_designer_is_notified(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, CustomRequestStatus::Fitting);
        $appointment = $this->fitting($customRequest, $profile);
        Notification::fake();

        $response = $this->actingAs($customer)->patch(route('account.custom-requests.fittings.update', [$customRequest, $appointment]), [
            'status' => FittingStatus::RescheduleRequested->value,
            'requested_scheduled_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'response_note' => 'I will be travelling. Friday afternoon works better.',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $appointment->refresh();
        $this->assertSame(FittingStatus::RescheduleRequested, $appointment->status);
        $this->assertSame('I will be travelling. Friday afternoon works better.', $appointment->response_note);
        $this->assertNotNull($appointment->responded_at);
        Notification::assertSentTo($profile->user, CustomRequestUpdated::class, fn (CustomRequestUpdated $notification): bool => $notification->title === 'Fitting response');
    }

    public function test_reschedule_request_requires_a_future_time_and_explanation(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, CustomRequestStatus::Fitting);
        $appointment = $this->fitting($customRequest, $profile);
        Notification::fake();

        $response = $this->actingAs($customer)->from(route('account.custom-requests.show', $customRequest))->patch(route('account.custom-requests.fittings.update', [$customRequest, $appointment]), [
            'status' => FittingStatus::RescheduleRequested->value,
            'requested_scheduled_at' => now()->subHour()->format('Y-m-d H:i:s'),
        ]);

        $response->assertRedirect(route('account.custom-requests.show', $customRequest))
            ->assertSessionHasErrors(['requested_scheduled_at', 'response_note']);
        $this->assertSame(FittingStatus::Proposed, $appointment->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_another_customer_cannot_respond_to_a_private_fitting(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $stranger = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, CustomRequestStatus::Fitting);
        $appointment = $this->fitting($customRequest, $profile);
        Notification::fake();

        $this->actingAs($stranger)->patch(route('account.custom-requests.fittings.update', [$customRequest, $appointment]), [
            'status' => FittingStatus::Accepted->value,
        ])->assertNotFound();

        $this->assertSame(FittingStatus::Proposed, $appointment->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_designer_new_proposal_closes_the_customers_reschedule_request(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, CustomRequestStatus::Fitting);
        $previousAppointment = $this->fitting($customRequest, $profile, [
            'status' => FittingStatus::RescheduleRequested,
            'requested_scheduled_at' => now()->addDays(5),
            'response_note' => 'Friday afternoon works better.',
        ]);
        Notification::fake();

        $response = $this->actingAs($profile->user)->post(route('designer.custom-requests.fittings.store', $customRequest), [
            'scheduled_at' => now()->addDays(5)->setTime(14, 0)->format('Y-m-d H:i:s'),
            'mode' => 'in_person',
            'address' => $profile->pickup_address,
            'instructions' => 'Please arrive ten minutes early.',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(FittingStatus::Cancelled, $previousAppointment->refresh()->status);
        $this->assertSame(FittingStatus::Proposed, $customRequest->fittingAppointments()->latest('id')->firstOrFail()->status);
        Notification::assertSentTo($customer, CustomRequestUpdated::class, fn (CustomRequestUpdated $notification): bool => $notification->title === 'Fitting proposed');
    }

    public function test_customer_sees_unread_count_and_opening_request_marks_designer_messages_read(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile);
        $message = $customRequest->messages()->create([
            'user_id' => $profile->user_id,
            'body' => 'Your fabric is ready for confirmation.',
        ]);

        $this->actingAs($customer)
            ->get(route('account.custom-requests.index'))
            ->assertOk()
            ->assertSee('1 unread message')
            ->assertSee('1 new');
        $this->actingAs($customer)
            ->get(route('account.custom-requests.show', $customRequest))
            ->assertOk();

        $this->assertNotNull($message->refresh()->read_at);
    }

    public function test_designer_sees_unread_count_and_opening_request_marks_customer_messages_read(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile);
        $message = $customRequest->messages()->create([
            'user_id' => $customer->id,
            'body' => 'Can you use the darker shade of emerald?',
        ]);

        $this->actingAs($profile->user)
            ->get(route('designer.custom-requests.index'))
            ->assertOk()
            ->assertSee('1 unread message')
            ->assertSee('1 new');
        $this->actingAs($profile->user)
            ->get(route('designer.custom-requests.show', $customRequest))
            ->assertOk();

        $this->assertNotNull($message->refresh()->read_at);
    }

    public function test_reminder_command_sends_each_due_reminder_only_once(): void
    {
        $this->travelTo('2026-11-29 10:00:00');
        [, $profile] = $this->designer();
        $quoteCustomer = User::factory()->create();
        $fittingCustomer = User::factory()->create();
        $deadlineCustomer = User::factory()->create();
        $quoteRequest = $this->customRequest($quoteCustomer, $profile, CustomRequestStatus::QuoteSent, 'ASX-COMMS-QUOTE');
        $fittingRequest = $this->customRequest($fittingCustomer, $profile, CustomRequestStatus::Fitting, 'ASX-COMMS-FITTING');
        $deadlineRequest = $this->customRequest($deadlineCustomer, $profile, CustomRequestStatus::InProduction, 'ASX-COMMS-DEADLINE');
        $deadlineRequest->update(['desired_date' => now()->addDays(2)]);
        $quote = CustomQuote::query()->create([
            'custom_request_id' => $quoteRequest->id,
            'designer_profile_id' => $profile->id,
            'version' => 1,
            'status' => CustomQuoteStatus::Sent,
            'line_items' => [['description' => 'Design and tailoring', 'amount_minor' => 10000000]],
            'subtotal_minor' => 10000000,
            'production_days' => 14,
            'expires_at' => now()->addHours(12),
        ]);
        $appointment = $this->fitting($fittingRequest, $profile, [
            'status' => FittingStatus::Accepted,
            'scheduled_at' => now()->addHours(12),
        ]);
        Notification::fake();

        $this->artisan('custom-orders:send-reminders')
            ->expectsOutputToContain('Sent 1 quote, 1 fitting and 1 deadline reminders.')
            ->assertSuccessful();
        $this->artisan('custom-orders:send-reminders')
            ->expectsOutputToContain('Sent 0 quote, 0 fitting and 0 deadline reminders.')
            ->assertSuccessful();

        Notification::assertSentToTimes($quoteCustomer, CustomRequestUpdated::class, 1);
        Notification::assertSentToTimes($fittingCustomer, CustomRequestUpdated::class, 1);
        Notification::assertSentToTimes($deadlineCustomer, CustomRequestUpdated::class, 1);
        Notification::assertSentToTimes($profile->user, CustomRequestUpdated::class, 2);
        $this->assertNotNull($quote->refresh()->reminder_sent_at);
        $this->assertNotNull($appointment->refresh()->reminder_sent_at);
        $this->assertNotNull($deadlineRequest->refresh()->deadline_reminder_sent_at);
    }

    /** @return array{User, DesignerProfile} */
    private function designer(): array
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Kemi Communication Studio',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 6,
            'categories' => ['Custom orders'],
            'bio' => 'A Nigerian bespoke studio producing carefully fitted occasion wear for modern customers.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@kemicommunication',
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
        $profile->update([
            'is_published' => true,
            'published_at' => now(),
            'offers_custom_orders' => true,
            'delivery_available' => true,
            'pickup_available' => true,
            'pickup_address' => '14 Fashion Street, Ikeja, Lagos',
        ]);

        return [$designer->refresh(), $profile->refresh()];
    }

    private function customRequest(
        User $customer,
        DesignerProfile $profile,
        CustomRequestStatus $status = CustomRequestStatus::Reviewing,
        string $reference = 'ASX-COMMS-REQUEST',
    ): CustomRequest {
        return CustomRequest::query()->create([
            'user_id' => $customer->id,
            'designer_profile_id' => $profile->id,
            'reference' => $reference,
            'status' => $status,
            'outfit_type' => 'Custom embroidered outfit',
            'description' => 'A professionally fitted custom outfit for a special event.',
            'occasion' => 'Wedding',
            'desired_date' => now()->addMonth(),
            'color' => 'Emerald',
            'fabric_source' => 'designer',
            'quantity' => 1,
            'budget_min_minor' => 8000000,
            'budget_max_minor' => 12000000,
            'fulfilment_method' => 'pickup',
            'contact_name' => $customer->name,
            'contact_email' => $customer->email,
            'contact_phone' => '+2348011112222',
            'measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 38, 'waist' => 31]],
            'submitted_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function fitting(CustomRequest $customRequest, DesignerProfile $profile, array $overrides = []): FittingAppointment
    {
        return $customRequest->fittingAppointments()->create(array_merge([
            'proposed_by_user_id' => $profile->user_id,
            'scheduled_at' => now()->addDays(3),
            'mode' => 'in_person',
            'address' => $profile->pickup_address,
            'instructions' => 'Arrive ten minutes early.',
            'status' => FittingStatus::Proposed,
        ], $overrides));
    }
}
