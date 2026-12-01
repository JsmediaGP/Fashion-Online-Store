<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\CustomOrderAttention;
use App\Enums\CustomRequestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\CustomProductionUpdate;
use App\Models\CustomQuote;
use App\Models\CustomRequest;
use App\Models\CustomRequestMessage;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\CustomOrderReminder;
use App\Services\CustomOrderMonitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCustomOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_team_can_open_custom_orders(): void
    {
        $request = $this->request(CustomRequestStatus::InProduction);

        foreach ([$request->user, $request->designerProfile->user] as $user) {
            $this->actingAs($user)->get(route('admin.custom-orders.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.custom-orders.show', $request))->assertForbidden();
        }

        $this->actingAs($this->staff())->get(route('admin.custom-orders.index'))->assertOk();
    }

    public function test_the_team_sees_the_request_but_not_the_measurements(): void
    {
        $request = $this->request(CustomRequestStatus::InProduction, ['measurement_snapshot' => ['unit' => 'inches', 'measurements' => ['chest' => 47.25]]]);

        $this->actingAs($this->staff())->get(route('admin.custom-orders.show', $request))
            ->assertOk()
            ->assertSee($request->reference)
            ->assertSee('Measurements are private')
            ->assertDontSee('47.25');
    }

    public function test_work_past_its_promised_date_is_late(): void
    {
        $late = $this->request(CustomRequestStatus::InProduction, ['desired_date' => today()->addMonth()]);
        $this->acceptQuote($late, today()->subDay()->toDateString());
        $promisedLater = $this->request(CustomRequestStatus::InProduction, ['desired_date' => today()->subWeek()]);
        $this->acceptQuote($promisedLater, today()->addMonth()->toDateString());
        $noPromise = $this->request(CustomRequestStatus::Fitting, ['desired_date' => today()->subDay()]);
        $this->request(CustomRequestStatus::Completed, ['desired_date' => today()->subDay()]);
        $this->request(CustomRequestStatus::InProduction, ['desired_date' => today()]);

        $this->assertIds([$late, $noPromise], CustomOrderAttention::Late);
    }

    public function test_work_due_in_the_next_days_is_due_soon_and_not_late(): void
    {
        $soon = $this->request(CustomRequestStatus::Confirmed, ['desired_date' => today()->addDays(3)]);
        $this->request(CustomRequestStatus::Confirmed, ['desired_date' => today()->addDays(4)]);

        $this->assertIds([$soon], CustomOrderAttention::DueSoon);
        $this->assertIds([], CustomOrderAttention::Late);
    }

    public function test_a_designer_who_does_not_reply_is_reported_until_they_write(): void
    {
        $request = $this->request(CustomRequestStatus::Submitted, ['status_changed_at' => now()->subDays(3)]);
        $this->request(CustomRequestStatus::Submitted, ['status_changed_at' => now()->subDay()]);
        CustomRequestMessage::factory()->create(['custom_request_id' => $request->id, 'user_id' => $request->user_id]);

        $this->assertIds([$request], CustomOrderAttention::WaitingForDesigner);

        CustomRequestMessage::factory()->create(['custom_request_id' => $request->id, 'user_id' => $request->designerProfile->user_id]);

        $this->assertIds([], CustomOrderAttention::WaitingForDesigner);
    }

    public function test_quiet_production_is_reported_until_there_is_an_update(): void
    {
        $request = $this->request(CustomRequestStatus::InProduction, ['status_changed_at' => now()->subDays(6)]);

        $this->assertIds([$request], CustomOrderAttention::ProductionQuiet);

        CustomProductionUpdate::factory()->create(['custom_request_id' => $request->id, 'user_id' => $request->designerProfile->user_id]);

        $this->assertIds([], CustomOrderAttention::ProductionQuiet);
    }

    public function test_a_customer_who_does_not_act_is_reported(): void
    {
        $quote = $this->request(CustomRequestStatus::QuoteSent, ['status_changed_at' => now()->subDays(6)]);
        $ready = $this->request(CustomRequestStatus::Ready, ['status_changed_at' => now()->subDays(6)]);
        CustomRequestMessage::factory()->create(['custom_request_id' => $quote->id, 'user_id' => $quote->designerProfile->user_id]);

        $this->assertIds([$quote, $ready], CustomOrderAttention::WaitingForCustomer);
    }

    public function test_a_status_change_restarts_the_clock(): void
    {
        $request = $this->request(CustomRequestStatus::Submitted, ['status_changed_at' => now()->subDays(9)]);

        $request->update(['status' => CustomRequestStatus::Reviewing]);

        $this->assertTrue($request->refresh()->status_changed_at->isToday());
        $this->assertIds([], CustomOrderAttention::WaitingForDesigner);
    }

    public function test_the_list_starts_with_what_needs_attention_and_can_be_searched(): void
    {
        $late = $this->request(CustomRequestStatus::InProduction, ['desired_date' => today()->subDay(), 'outfit_type' => 'Late agbada']);
        $this->request(CustomRequestStatus::InProduction, ['outfit_type' => 'Calm kaftan', 'desired_date' => today()->addMonth()]);

        Livewire::actingAs($this->staff())->test('pages::admin.custom-orders.index')
            ->assertSee('Late agbada')
            ->assertDontSee('Calm kaftan')
            ->call('show', 'all')
            ->assertSee('Calm kaftan')
            ->set('search', $late->reference)
            ->assertSee('Late agbada')
            ->assertDontSee('Calm kaftan')
            ->set('view', 'nonsense')
            ->assertOk();
    }

    public function test_the_team_can_remind_the_designer_once_a_day(): void
    {
        Notification::fake();
        $staff = $this->staff();
        $request = $this->request(CustomRequestStatus::InProduction, ['desired_date' => today()->subDay()]);
        $page = Livewire::actingAs($staff)->test('pages::admin.custom-orders.show', ['customRequest' => $request]);

        $page->call('remind')->assertHasNoErrors()->call('remind')->assertHasErrors('reminder');

        Notification::assertSentToTimes($request->designerProfile->user, CustomOrderReminder::class, 1);
        Notification::assertNotSentTo($request->user, CustomOrderReminder::class);
        $this->assertSame($staff->id, AuditLog::query()->where('event', 'custom_request.reminder_sent')->sole()->actor_id);

        $this->travel(25)->hours();
        $page->call('remind')->assertHasNoErrors();
    }

    public function test_the_customer_is_reminded_when_it_is_their_turn(): void
    {
        Notification::fake();
        $request = $this->request(CustomRequestStatus::QuoteSent, ['status_changed_at' => now()->subDays(6)]);

        Livewire::actingAs($this->staff())->test('pages::admin.custom-orders.show', ['customRequest' => $request])->call('remind');

        Notification::assertSentTo($request->user, CustomOrderReminder::class, fn (CustomOrderReminder $reminder): bool => str_contains($reminder->toArray($request->user)['url'], "/account/custom-requests/{$request->id}"));
    }

    public function test_a_healthy_request_cannot_be_reminded(): void
    {
        $request = $this->request(CustomRequestStatus::InProduction);
        Notification::fake();

        Livewire::actingAs($this->staff())->test('pages::admin.custom-orders.show', ['customRequest' => $request])->call('remind')->assertHasErrors('reminder');

        Notification::assertNothingSent();
    }

    /** @param list<CustomRequest> $expected */
    private function assertIds(array $expected, CustomOrderAttention $attention): void
    {
        $this->assertEqualsCanonicalizing(
            collect($expected)->pluck('id')->all(),
            app(CustomOrderMonitor::class)->query($attention)->pluck('id')->all(),
        );
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => UserRole::Staff]);
    }

    /** @param array<string, mixed> $attributes */
    private function request(CustomRequestStatus $status, array $attributes = []): CustomRequest
    {
        return CustomRequest::factory()->for(DesignerProfile::query()->first() ?? $this->designerProfile(), 'designerProfile')->create([
            'status' => $status,
            'desired_date' => today()->addMonths(2),
            ...$attributes,
        ]);
    }

    private function acceptQuote(CustomRequest $request, string $completion): void
    {
        $quote = CustomQuote::factory()->create([
            'custom_request_id' => $request->id,
            'designer_profile_id' => $request->designer_profile_id,
            'expected_completion_date' => $completion,
        ]);
        $request->update(['accepted_quote_id' => $quote->id]);
    }

    private function designerProfile(): DesignerProfile
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Bespoke',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 6,
            'categories' => ['Custom orders'],
            'bio' => 'A Nigerian bespoke studio producing carefully fitted occasion wear for modern customers.',
            'portfolio_url' => null,
            'instagram_handle' => null,
        ]);

        return app(ReviewDesignerApplication::class)->approve($application, User::factory()->administrator()->create());
    }
}
