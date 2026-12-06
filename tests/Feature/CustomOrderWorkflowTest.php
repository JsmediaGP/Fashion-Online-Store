<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CustomQuoteStatus;
use App\Enums\CustomRequestStatus;
use App\Enums\FulfilmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\DesignerOrder;
use App\Models\DesignerProfile;
use App\Models\MeasurementProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomOrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_save_an_encrypted_measurement_profile(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('account.measurements.store'), [
            'name' => 'Event fit',
            'unit' => 'inches',
            'measurements' => ['chest' => 38.5, 'waist' => 31],
            'notes' => 'I prefer a relaxed fit.',
            'is_default' => true,
        ])->assertRedirect();

        $profile = MeasurementProfile::query()->sole();
        $this->assertSame(38.5, (float) $profile->measurements['chest']);
        $this->assertSame('I prefer a relaxed fit.', $profile->notes);
        $raw = DB::table('measurement_profiles')->value('measurements');
        $this->assertStringNotContainsString('38.5', $raw);
    }

    public function test_customer_can_submit_a_custom_request_with_private_references(): void
    {
        Storage::fake('local');
        [$designer, $profile] = $this->designer();
        $customer = User::factory()->create();
        $measurement = $customer->measurementProfiles()->create([
            'name' => 'Main', 'unit' => 'inches', 'measurements' => ['chest' => 38], 'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->get(route('account.custom-requests.create', $profile))
            ->assertOk()
            ->assertSee($profile->brand_name)
            ->assertSee('Address line 2')
            ->assertSee('Delivery instructions')
            ->assertSee('Round sleeve / bicep')
            ->assertSee('Park / terminal waybill');
        $this->actingAs($customer)->get(route('account.custom-requests.index'))->assertOk();

        $response = $this->actingAs($customer)->post(route('account.custom-requests.store'), $this->requestData($profile, [
            'measurement_profile_id' => $measurement->id,
            'reference_images' => [UploadedFile::fake()->image('inspiration.jpg')],
        ]));

        $customRequest = CustomRequest::query()->sole();
        $response->assertRedirect(route('account.custom-requests.show', $customRequest));
        $this->assertSame(CustomRequestStatus::Submitted, $customRequest->status);
        $this->assertSame(38, $customRequest->measurement_snapshot['measurements']['chest']);
        Storage::disk('local')->assertExists($customRequest->attachments()->sole()->path);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $designer->id]);
        $this->actingAs($customer)->get(route('account.custom-requests.show', $customRequest))->assertOk()->assertSee($customRequest->reference);
    }

    public function test_designer_can_quote_and_customer_acceptance_creates_an_existing_checkout_order(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile);

        $this->actingAs($profile->user)->post(route('designer.custom-requests.quotes.store', $customRequest), [
            'line_items' => [
                ['description' => 'Fabric', 'amount' => 30000],
                ['description' => 'Design and tailoring', 'amount' => 70000],
            ],
            'production_days' => 14,
            'expected_completion_date' => now()->addDays(14)->toDateString(),
            'expires_at' => now()->addDays(5)->toDateString(),
            'notes' => 'Includes one fitting.',
        ])->assertRedirect();

        $quote = CustomQuote::query()->sole();
        $this->assertSame(CustomQuoteStatus::Sent, $quote->status);
        $this->assertSame(10000000, $quote->subtotal_minor);
        $this->actingAs($profile->user)->get(route('designer.custom-requests.index'))->assertOk();
        $this->actingAs($profile->user)->get(route('designer.custom-requests.show', $customRequest))->assertOk()->assertSee($customRequest->reference);

        $response = $this->actingAs($customer)->post(route('account.custom-requests.quotes.accept', [$customRequest, $quote]), ['accept_terms' => '1']);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $response->assertRedirect(route('account.orders.show', $order->order_number));
        $this->assertSame(OrderStatus::AwaitingPayment, $order->status);
        $this->assertSame(500000, $order->platform_fee_minor);
        $this->assertSame(10500000, $order->total_minor);
        $this->assertSame(CustomRequestStatus::AwaitingPayment, $customRequest->refresh()->status);
        $this->assertNotNull($customRequest->designer_order_id);
        $this->assertDatabaseHas('order_items', ['sku' => $customRequest->reference, 'line_total_minor' => 10000000]);
        $this->actingAs($customer)->get(route('account.custom-requests.show', $customRequest))->assertOk()->assertSee($order->order_number);
    }

    public function test_designer_cannot_send_a_new_quote_after_production_starts(): void
    {
        [, $profile] = $this->designer();
        $customRequest = $this->customRequest(User::factory()->create(), $profile, ['status' => CustomRequestStatus::InProduction]);

        $this->actingAs($profile->user)->post(route('designer.custom-requests.quotes.store', $customRequest), [
            'line_items' => [['description' => 'Extra charge', 'amount' => 50000]],
            'production_days' => 7,
            'expires_at' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors(['quote' => 'This request can no longer be quoted.']);

        $this->assertSame(CustomRequestStatus::InProduction, $customRequest->refresh()->status);
        $this->assertDatabaseCount('custom_quotes', 0);
    }

    public function test_accepting_a_quote_requires_agreeing_to_the_terms(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile);
        $quote = CustomQuote::factory()->for($customRequest)->create([
            'designer_profile_id' => $profile->id,
            'status' => CustomQuoteStatus::Sent,
            'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($customer)
            ->post(route('account.custom-requests.quotes.accept', [$customRequest, $quote]))
            ->assertSessionHasErrors(['accept_terms' => 'Tick the box to agree to the terms and returns policy.']);

        $this->assertSame(CustomQuoteStatus::Sent, $quote->refresh()->status);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_cannot_accept_a_quote_after_the_request_is_closed(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile, ['status' => CustomRequestStatus::Declined]);
        $quote = CustomQuote::factory()->for($customRequest)->create([
            'designer_profile_id' => $profile->id,
            'status' => CustomQuoteStatus::Sent,
            'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($customer)
            ->post(route('account.custom-requests.quotes.accept', [$customRequest, $quote]), ['accept_terms' => '1'])
            ->assertSessionHasErrors(['quote' => 'This quote is no longer available.']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_designer_cannot_decline_a_request_in_production(): void
    {
        [, $profile] = $this->designer();
        $customRequest = $this->customRequest(User::factory()->create(), $profile, ['status' => CustomRequestStatus::InProduction]);

        $this->actingAs($profile->user)
            ->patch(route('designer.custom-requests.update', $customRequest), ['decision' => 'decline', 'reason' => 'Too busy.'])
            ->assertSessionHasErrors('decision');

        $this->assertSame(CustomRequestStatus::InProduction, $customRequest->refresh()->status);
        $this->assertDatabaseCount('custom_request_messages', 0);
    }

    public function test_declining_a_request_withdraws_its_open_quote(): void
    {
        [, $profile] = $this->designer();
        $customRequest = $this->customRequest(User::factory()->create(), $profile, ['status' => CustomRequestStatus::QuoteSent]);
        $quote = CustomQuote::factory()->for($customRequest)->create([
            'designer_profile_id' => $profile->id,
            'status' => CustomQuoteStatus::Sent,
        ]);

        $this->actingAs($profile->user)
            ->patch(route('designer.custom-requests.update', $customRequest), ['decision' => 'decline', 'reason' => 'Fabric is unavailable.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(CustomRequestStatus::Declined, $customRequest->refresh()->status);
        $this->assertSame(CustomQuoteStatus::Superseded, $quote->refresh()->status);
        $this->assertDatabaseHas('custom_request_messages', ['body' => 'Fabric is unavailable.']);
    }

    public function test_designer_cannot_restart_the_review_of_a_request_in_production(): void
    {
        [, $profile] = $this->designer();
        $customRequest = $this->customRequest(User::factory()->create(), $profile, ['status' => CustomRequestStatus::InProduction]);

        $this->actingAs($profile->user)
            ->patch(route('designer.custom-requests.update', $customRequest), ['decision' => 'review'])
            ->assertSessionHasErrors(['decision' => 'This request is not waiting for a review.']);

        $this->assertSame(CustomRequestStatus::InProduction, $customRequest->refresh()->status);
    }

    public function test_a_cancelled_request_cannot_be_moved_back_into_production(): void
    {
        [, $profile] = $this->designer();
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid]);
        $designerOrder = DesignerOrder::factory()->for($order)->for($profile, 'designerProfile')->create(['status' => OrderStatus::Cancelled]);
        $customRequest = $this->customRequest(User::factory()->create(), $profile, [
            'status' => CustomRequestStatus::Cancelled,
            'designer_order_id' => $designerOrder->id,
        ]);

        $this->actingAs($profile->user)
            ->post(route('designer.custom-requests.production-updates.store', $customRequest), ['stage' => 'cutting', 'message' => 'Cutting has started.'])
            ->assertSessionHasErrors('production');
        $this->actingAs($profile->user)
            ->post(route('designer.custom-requests.fittings.store', $customRequest), [
                'scheduled_at' => now()->addWeek()->format('Y-m-d H:i'),
                'mode' => 'in_person',
                'address' => '14 Fashion Street, Ikeja',
            ])
            ->assertSessionHasErrors('fitting');

        $this->assertSame(CustomRequestStatus::Cancelled, $customRequest->refresh()->status);
    }

    public function test_custom_request_is_private_to_its_customer_and_designer(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $stranger = User::factory()->create();
        $customRequest = $this->customRequest($customer, $profile);

        $this->actingAs($stranger)
            ->get(route('account.custom-requests.show', $customRequest))
            ->assertNotFound();

        $this->actingAs($stranger)
            ->post(route('custom-requests.messages.store', $customRequest), ['body' => 'Let me in'])
            ->assertNotFound();

        $this->assertDatabaseCount('custom_request_messages', 0);
    }

    public function test_designer_can_filter_and_search_only_their_custom_requests(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create(['name' => 'Ada Emerald']);
        $newRequest = $this->customRequest($customer, $profile, [
            'reference' => 'ASX-CUS-EMERALD',
            'status' => CustomRequestStatus::Submitted,
            'outfit_type' => 'Emerald bridal gown',
            'fulfilment_method' => FulfilmentMethod::Pickup,
        ]);
        $this->customRequest($customer, $profile, [
            'reference' => 'ASX-CUS-TUXEDO',
            'status' => CustomRequestStatus::QuoteSent,
            'outfit_type' => 'Black wedding tuxedo',
            'fulfilment_method' => FulfilmentMethod::CourierDelivery,
        ]);

        [, $otherProfile] = $this->designer();
        $this->customRequest($customer, $otherProfile, [
            'reference' => 'ASX-CUS-PRIVATE',
            'status' => CustomRequestStatus::Submitted,
            'outfit_type' => 'Emerald private request',
        ]);

        $response = $this->actingAs($profile->user)->get(route('designer.custom-requests.index', [
            'queue' => 'new',
            'q' => 'Emerald',
            'fulfilment' => FulfilmentMethod::Pickup->value,
            'sort' => 'needed_soon',
        ]));

        $response->assertOk()
            ->assertSee($newRequest->reference)
            ->assertDontSee('ASX-CUS-TUXEDO')
            ->assertDontSee('ASX-CUS-PRIVATE')
            ->assertViewHas('activeQueue', 'new');
    }

    public function test_designer_custom_request_workspace_has_accurate_queue_counts(): void
    {
        [, $profile] = $this->designer();
        $customer = User::factory()->create();
        $statuses = [
            CustomRequestStatus::Submitted,
            CustomRequestStatus::Reviewing,
            CustomRequestStatus::ChangesRequested,
            CustomRequestStatus::QuoteSent,
            CustomRequestStatus::AwaitingPayment,
            CustomRequestStatus::InProduction,
            CustomRequestStatus::Fitting,
            CustomRequestStatus::Completed,
        ];

        foreach ($statuses as $index => $status) {
            $this->customRequest($customer, $profile, [
                'reference' => 'ASX-CUS-COUNT'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'status' => $status,
            ]);
        }

        $response = $this->actingAs($profile->user)->get(route('designer.custom-requests.index'));

        $response->assertOk()
            ->assertViewHas('summaryCounts', fn (array $counts): bool => $counts === [
                'new' => 1,
                'quote_work' => 2,
                'awaiting_customer' => 2,
                'active_work' => 2,
            ])
            ->assertViewHas('queues', fn (array $queues): bool => $queues['all']['count'] === 8
                && $queues['quote_work']['count'] === 2
                && $queues['closed']['count'] === 1);
    }

    /** @return array{User, DesignerProfile} */
    private function designer(): array
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
            'brand_name' => 'Ayo Bespoke',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 6,
            'categories' => ['Custom orders'],
            'bio' => 'A Nigerian bespoke studio producing carefully fitted occasion wear for modern customers.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayobespoke',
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

    /** @param array<string, mixed> $overrides */
    private function customRequest(User $customer, DesignerProfile $profile, array $overrides = []): CustomRequest
    {
        return CustomRequest::create(array_merge([
            ...$this->requestData($profile),
            'user_id' => $customer->id,
            'reference' => 'ASX-CUS-TEST01',
            'status' => CustomRequestStatus::Reviewing,
            'fabric_source' => 'designer',
            'budget_min_minor' => 8000000,
            'budget_max_minor' => 12000000,
            'measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 38, 'waist' => 31]],
            'submitted_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function requestData(DesignerProfile $profile, array $overrides = []): array
    {
        return array_merge([
            'designer_profile_id' => $profile->id,
            'outfit_type' => 'Embroidered agbada',
            'description' => 'A modern three-piece agbada with subtle gold embroidery and a clean structured fit.',
            'occasion' => 'Wedding',
            'desired_date' => now()->addMonth()->toDateString(),
            'color' => 'Emerald',
            'fabric_source' => 'designer',
            'fabric_details' => 'Premium breathable fabric.',
            'quantity' => 1,
            'budget_min' => 80000,
            'budget_max' => 120000,
            'fulfilment_method' => FulfilmentMethod::Pickup->value,
            'contact_name' => 'Ada Customer',
            'contact_email' => 'ada@example.com',
            'contact_phone' => '+2348011112222',
            'customer_note' => 'Please keep the embroidery understated.',
            'measurement_unit' => 'inches',
            'measurements' => ['chest' => 38, 'waist' => 31],
        ], $overrides);
    }
}
