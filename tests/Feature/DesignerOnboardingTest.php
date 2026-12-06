<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Enums\DesignerApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DesignerOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_verified_customer_can_open_the_designer_application(): void
    {
        $user = User::factory()->create(['onboarding_path' => 'designer']);

        $this->actingAs($user)
            ->get(route('designer.application'))
            ->assertOk()
            ->assertSee('Bring your fashion business online');
    }

    public function test_the_designer_application_validates_required_business_information(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test('pages::designer.apply')
            ->set('brand_name', '')
            ->set('categories', [])
            ->call('submit')
            ->assertHasErrors(['brand_name', 'business_phone', 'city', 'state', 'categories', 'bio', 'acceptsAgreement']);
    }

    public function test_a_customer_can_submit_the_application_from_the_onboarding_page(): void
    {
        $user = User::factory()->create(['designer_agreement_version' => null, 'designer_agreement_accepted_at' => null]);

        Livewire::actingAs($user)
            ->test('pages::designer.apply')
            ->set('brand_name', 'Ayo Stitches')
            ->set('business_phone', '+234 801 234 5678')
            ->set('city', 'Ikeja')
            ->set('state', 'Lagos')
            ->set('years_experience', 5)
            ->set('categories', ['Ready-to-wear', 'Custom orders'])
            ->set('bio', 'A Nigerian fashion studio creating thoughtful contemporary pieces with careful finishing for everyday life and special occasions.')
            ->set('portfolio_url', 'https://example.com/lookbook')
            ->set('instagram_handle', '@ayostitches')
            ->set('acceptsAgreement', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('designer.application'));

        $this->assertDatabaseHas('designer_applications', [
            'user_id' => $user->id,
            'brand_name' => 'Ayo Stitches',
            'status' => DesignerApplicationStatus::UnderReview->value,
        ]);
        $this->assertSame(config('marketplace.designer_agreement_version'), $user->refresh()->designer_agreement_version);
        $this->assertNotNull($user->designer_agreement_accepted_at);
    }

    public function test_a_customer_cannot_open_the_designer_studio(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('designer.studio'))
            ->assertForbidden();
    }

    public function test_an_approved_designer_can_open_the_designer_studio(): void
    {
        $user = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($user, [
            'brand_name' => 'Ayo Stitches',
            'business_phone' => '+2348012345678',
            'city' => 'Ikeja',
            'state' => 'Lagos',
            'years_experience' => 5,
            'categories' => ['Ready-to-wear'],
            'bio' => 'A Nigerian fashion studio creating contemporary ready-to-wear and occasion pieces.',
            'portfolio_url' => 'https://example.com/portfolio',
            'instagram_handle' => '@ayostitches',
        ]);

        $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));

        $this->actingAs($user->refresh())
            ->get(route('designer.studio'))
            ->assertOk()
            ->assertSee('Ayo Stitches')
            ->assertSee('Prepare your studio');
    }
}
