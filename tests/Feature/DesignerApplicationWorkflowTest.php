<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Enums\UserRole;
use App\Models\DesignerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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
