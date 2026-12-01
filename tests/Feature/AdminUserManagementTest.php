<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\AccountStatus;
use App\Enums\DesignerProfileStatus;
use App\Enums\UserRole;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\AccountStatusChanged;
use App\Services\AccountModerationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_suspend_and_reactivate_a_customer(): void
    {
        $administrator = User::factory()->administrator()->create();
        $customer = User::factory()->create();
        Notification::fake();

        Livewire::actingAs($administrator)
            ->test('pages::admin.users.index')
            ->call('confirmSuspension', $customer->id)
            ->set('reason', 'Repeated fraudulent payments.')
            ->call('suspend')
            ->assertHasNoErrors();

        $this->assertSame(AccountStatus::Suspended, $customer->refresh()->status);
        $this->assertSame('Repeated fraudulent payments.', $customer->suspension_reason);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $administrator->id, 'event' => 'user.suspended', 'auditable_id' => $customer->id]);
        Notification::assertSentTo($customer, AccountStatusChanged::class, fn (AccountStatusChanged $notification): bool => $notification->suspended && $notification->reason === 'Repeated fraudulent payments.');

        Livewire::actingAs($administrator)->test('pages::admin.users.index')->call('reactivate', $customer->id)->assertHasNoErrors();

        $this->assertSame(AccountStatus::Active, $customer->refresh()->status);
        $this->assertNull($customer->suspension_reason);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.reactivated', 'auditable_id' => $customer->id]);
    }

    public function test_suspending_a_designer_hides_their_storefront_until_reactivated(): void
    {
        $administrator = User::factory()->administrator()->create();
        $profile = $this->publishedDesigner($administrator);
        $moderation = app(AccountModerationService::class);

        $moderation->suspend($profile->user->refresh(), $administrator, 'Counterfeit products were sold.');

        $this->assertSame(DesignerProfileStatus::Suspended, $profile->refresh()->status);
        $this->get(route('designers.show', $profile))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('account.custom-requests.create', $profile))->assertNotFound();

        $moderation->reactivate($profile->user->refresh(), $administrator);

        $this->get(route('designers.show', $profile))->assertOk();
    }

    public function test_suspension_requires_a_clear_reason(): void
    {
        $customer = User::factory()->create();

        Livewire::actingAs(User::factory()->administrator()->create())
            ->test('pages::admin.users.index')
            ->call('confirmSuspension', $customer->id)
            ->set('reason', 'Spam')
            ->call('suspend')
            ->assertHasErrors(['reason' => 'min']);

        $this->assertSame(AccountStatus::Active, $customer->refresh()->status);
    }

    public function test_administrators_cannot_suspend_themselves_or_each_other(): void
    {
        $administrator = User::factory()->administrator()->create();
        $colleague = User::factory()->administrator()->create();

        foreach ([$administrator, $colleague] as $target) {
            Livewire::actingAs($administrator)
                ->test('pages::admin.users.index')
                ->call('confirmSuspension', $target->id)
                ->set('reason', 'This should never be possible.')
                ->call('suspend')
                ->assertHasErrors('reason');

            $this->assertSame(AccountStatus::Active, $target->refresh()->status);
        }
    }

    public function test_staff_cannot_suspend_accounts(): void
    {
        $customer = User::factory()->create();
        $this->expectException(AuthorizationException::class);

        app(AccountModerationService::class)->suspend($customer, User::factory()->create(['role' => UserRole::Staff]), 'Staff are not allowed to do this.');
    }

    public function test_users_can_be_searched_and_filtered(): void
    {
        User::factory()->create(['name' => 'Findable Person']);
        User::factory()->suspended()->create(['name' => 'Suspended Person']);

        Livewire::actingAs(User::factory()->administrator()->create())
            ->test('pages::admin.users.index')
            ->set('search', 'Findable')
            ->assertSee('Findable Person')
            ->assertDontSee('Suspended Person')
            ->set('search', '')
            ->set('status', 'suspended')
            ->assertSee('Suspended Person')
            ->assertDontSee('Findable Person');
    }

    private function publishedDesigner(User $administrator): DesignerProfile
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            'brand_name' => 'Ayo Stitches', 'business_phone' => '+2348012345678', 'city' => 'Ikeja', 'state' => 'Lagos',
            'years_experience' => 5, 'categories' => ['Custom orders'], 'bio' => 'A Nigerian fashion studio creating contemporary occasion pieces.',
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
        $profile->update(['is_published' => true, 'published_at' => now(), 'offers_custom_orders' => true, 'logo_path' => 'designer-profiles/demo/logo.jpg']);

        return $profile->refresh();
    }
}
