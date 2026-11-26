<?php

namespace Tests\Feature;

use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Enums\UserRole;
use App\Models\DesignerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDesignerReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_cannot_access_the_designer_review_queue(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.designer-applications.index'))
            ->assertForbidden();
    }

    public function test_an_administrator_can_view_the_review_queue_and_application(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = $this->application();

        $this->actingAs($administrator)
            ->get(route('admin.designer-applications.index'))
            ->assertOk()
            ->assertSee('Ayo Stitches');

        $this->actingAs($administrator)
            ->get(route('admin.designer-applications.show', $application))
            ->assertOk()
            ->assertSee('Brand story')
            ->assertSee('Approve designer');
    }

    public function test_an_administrator_can_approve_an_application_from_the_review_screen(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = $this->application();

        Livewire::actingAs($administrator)
            ->test('pages::admin.designers.show', ['designerApplication' => $application])
            ->call('approve')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.designer-applications.index'));

        $this->assertSame(DesignerApplicationStatus::Approved, $application->refresh()->status);
        $this->assertSame(UserRole::Designer, $application->user->refresh()->role);
        $this->assertNotNull($application->designerProfile);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'designer_application.approved',
        ]);
    }

    public function test_requesting_changes_requires_clear_notes(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = $this->application();

        Livewire::actingAs($administrator)
            ->test('pages::admin.designers.show', ['designerApplication' => $application])
            ->set('notes', 'Short')
            ->call('requestChanges')
            ->assertHasErrors(['notes']);

        $this->assertSame(DesignerApplicationStatus::UnderReview, $application->refresh()->status);
    }

    public function test_an_administrator_can_request_changes_with_an_explanation(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = $this->application();

        Livewire::actingAs($administrator)
            ->test('pages::admin.designers.show', ['designerApplication' => $application])
            ->set('notes', 'Please add a working portfolio link with recent pieces.')
            ->call('requestChanges')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.designer-applications.index'));

        $application->refresh();
        $this->assertSame(DesignerApplicationStatus::RevisionRequested, $application->status);
        $this->assertSame('Please add a working portfolio link with recent pieces.', $application->review_notes);
    }

    public function test_an_administrator_can_reject_an_application_with_an_explanation(): void
    {
        $administrator = User::factory()->administrator()->create();
        $application = $this->application();

        Livewire::actingAs($administrator)
            ->test('pages::admin.designers.show', ['designerApplication' => $application])
            ->set('notes', 'The submitted portfolio does not demonstrate original fashion work.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertSame(DesignerApplicationStatus::Rejected, $application->refresh()->status);
    }

    private function application(): DesignerApplication
    {
        $applicant = User::factory()->create();

        return app(SubmitDesignerApplication::class)->handle($applicant, [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear', 'Custom orders'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and made-to-measure occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayostitches',
        ]);
    }
}
