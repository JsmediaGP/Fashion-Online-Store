<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\BusinessRegistrationType;
use App\Enums\DesignerApplicationStatus;
use App\Enums\UserRole;
use App\Models\DesignerProfile;
use App\Models\User;
use App\Notifications\DesignerRegistrationChecked;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DesignerApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_submit_a_designer_application(): void
    {
        $customer = User::factory()->create();

        $application = app(SubmitDesignerApplication::class)->handle($customer, $this->validApplicationData());

        $this->assertSame(DesignerApplicationStatus::UnderReview, $application->status);
        $this->assertSame('ayo-stitches', $application->slug);
        $this->assertNotNull($application->submitted_at);
        $this->assertDatabaseHas('designer_applications', [
            'user_id' => $customer->id,
            'brand_name' => 'Ayo Stitches',
            'status' => DesignerApplicationStatus::UnderReview->value,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $customer->id,
            'event' => 'designer_application.submitted',
        ]);
    }

    public function test_an_administrator_can_approve_an_application(): void
    {
        $customer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($customer, $this->validApplicationData());

        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));

        $this->assertInstanceOf(DesignerProfile::class, $profile);
        $this->assertSame(DesignerApplicationStatus::Approved, $application->refresh()->status);
        $this->assertSame(UserRole::Designer, $customer->refresh()->role);
        $this->assertSame($application->id, $profile->designer_application_id);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'designer_application.approved',
        ]);
    }

    public function test_a_customer_cannot_review_an_application(): void
    {
        $applicant = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $application = app(SubmitDesignerApplication::class)->handle($applicant, $this->validApplicationData());

        $this->expectException(HttpException::class);

        $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $otherCustomer));
    }

    public function test_an_applicant_can_reopen_a_returned_application_without_optional_links(): void
    {
        $applicant = User::factory()->create();
        $application = app(SubmitDesignerApplication::class)->handle($applicant, [...$this->validApplicationData(), 'portfolio_url' => null, 'instagram_handle' => null]);
        app(ReviewDesignerApplication::class)->requestRevision($application, User::factory()->administrator()->create(), 'Please add a portfolio link.');

        $this->actingAs($applicant)->get(route('designer.application'))->assertOk()->assertSee('Please add a portfolio link.');
    }

    public function test_revision_requests_require_an_explanation(): void
    {
        $customer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($customer, $this->validApplicationData());

        $this->expectException(ValidationException::class);

        app(ReviewDesignerApplication::class)->requestRevision($application, $administrator, '');
    }

    public function test_an_application_under_review_cannot_be_resubmitted(): void
    {
        $customer = User::factory()->create();
        $submit = app(SubmitDesignerApplication::class);
        $submit->handle($customer, $this->validApplicationData());

        $this->expectException(HttpException::class);

        $submit->handle($customer->refresh(), $this->validApplicationData());
    }

    public function test_business_registration_is_optional_and_saved_in_a_standard_form(): void
    {
        $registered = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            ...$this->validApplicationData(), 'registration_type' => 'cac_company', 'registration_number' => ' rc 1234567 ',
        ]);
        $unregistered = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            ...$this->validApplicationData(), 'brand_name' => 'Tunde Tailors', 'registration_type' => '', 'registration_number' => 'RC999',
        ]);

        $this->assertSame(BusinessRegistrationType::CacCompany, $registered->registration_type);
        $this->assertSame('RC1234567', $registered->registration_number);
        $this->assertNull($unregistered->registration_type);
        $this->assertNull($unregistered->registration_number);
    }

    public function test_application_form_asks_for_the_number_when_a_registration_is_chosen(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test('pages::designer.apply')
            ->set('registration_type', BusinessRegistrationType::CacBusinessName->value)
            ->call('submit')
            ->assertHasErrors(['registration_number' => 'required_with']);
    }

    public function test_a_reviewer_can_mark_the_registration_as_checked_and_customers_cannot(): void
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            ...$this->validApplicationData(), 'registration_type' => 'cac_business_name', 'registration_number' => 'BN3456789',
        ]);
        $staff = User::factory()->create(['role' => UserRole::Staff]);
        Notification::fake();

        Livewire::actingAs($staff)
            ->test('pages::admin.designers.show', ['designerApplication' => $application])
            ->assertSee('BN number: BN3456789')
            ->call('confirmRegistration')
            ->assertSee('Checked by '.$staff->name);

        $this->assertNotNull($application->refresh()->registration_checked_at);
        $this->assertSame($staff->id, $application->registration_checked_by);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $staff->id, 'event' => 'designer_application.registration_checked']);
        Notification::assertSentTo($application->user, DesignerRegistrationChecked::class, fn (DesignerRegistrationChecked $notification, array $channels): bool => in_array('mail', $channels, true)
            && str_contains($notification->toArray($application->user)['message'], 'BN number BN3456789'));

        $this->expectException(HttpException::class);
        app(ReviewDesignerApplication::class)->confirmRegistration($application, User::factory()->create());
    }

    public function test_an_application_without_a_registration_cannot_be_marked_as_checked(): void
    {
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), $this->validApplicationData());

        $this->expectException(ValidationException::class);

        app(ReviewDesignerApplication::class)->confirmRegistration($application, User::factory()->administrator()->create());
    }

    public function test_changing_the_registration_number_needs_a_new_check(): void
    {
        $applicant = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $submit = app(SubmitDesignerApplication::class);
        $review = app(ReviewDesignerApplication::class);
        $data = [...$this->validApplicationData(), 'registration_type' => 'cac_company', 'registration_number' => 'RC1234567'];
        $application = $submit->handle($applicant, $data);
        $review->confirmRegistration($application, $administrator);
        $review->requestRevision($application, $administrator, 'Please add a portfolio link.');

        $submit->handle($applicant->refresh(), $data);
        $this->assertNotNull($application->refresh()->registration_checked_at);

        $review->requestRevision($application, $administrator, 'Please add a portfolio link.');
        $submit->handle($applicant->refresh(), [...$data, 'registration_number' => 'RC7654321']);
        $this->assertNull($application->refresh()->registration_checked_at);
        $this->assertNull($application->registration_checked_by);
    }

    public function test_storefront_shows_the_registered_business_badge_only_after_a_check(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle(User::factory()->create(), [
            ...$this->validApplicationData(), 'registration_type' => 'cac_company', 'registration_number' => 'RC1234567',
        ]);
        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));
        $profile->update(['is_published' => true, 'published_at' => now()]);

        $this->get(route('designers.show', $profile))->assertOk()->assertDontSee('Registered business');

        app(ReviewDesignerApplication::class)->confirmRegistration($application, $administrator);

        $this->get(route('designers.show', $profile))->assertOk()->assertSee('Registered business');
    }

    /** @return array<string, mixed> */
    private function validApplicationData(): array
    {
        return [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Womenswear', 'Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayostitches',
        ];
    }
}
