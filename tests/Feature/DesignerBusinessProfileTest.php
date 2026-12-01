<?php

namespace Tests\Feature;

use App\Actions\Designers\ReviewDesignerApplication;
use App\Actions\Designers\SubmitDesignerApplication;
use App\Models\DesignerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DesignerBusinessProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_approved_designers_can_edit_a_business_profile(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('designer.business-profile'))
            ->assertForbidden();

        [$designer] = $this->approvedDesigner();

        $this->actingAs($designer->refresh())
            ->get(route('designer.business-profile'))
            ->assertOk()
            ->assertSee('Business profile');
    }

    public function test_a_designer_can_complete_and_publish_their_business_profile(): void
    {
        Storage::fake('public');
        [$designer, $profile] = $this->approvedDesigner();

        Livewire::actingAs($designer->refresh())
            ->test('pages::designer.business-profile')
            ->set('brand_name', 'Ayo Stitches')
            ->set('bio', 'A contemporary Nigerian fashion studio creating thoughtfully finished pieces for everyday life, celebrations and memorable occasions.')
            ->set('city', 'Ikeja')
            ->set('state', 'Lagos')
            ->set('categories', ['Ready-to-wear', 'Custom orders'])
            ->set('business_email', 'hello@ayostitches.test')
            ->set('business_phone', '+234 801 234 5678')
            ->set('offers_ready_to_wear', true)
            ->set('offers_custom_orders', true)
            ->set('turnaround_min_days', 7)
            ->set('turnaround_max_days', 14)
            ->set('delivery_available', true)
            ->set('logo', UploadedFile::fake()->image('logo.jpg', 400, 400))
            ->call('save')
            ->assertHasNoErrors()
            ->call('togglePublished')
            ->assertHasNoErrors();

        $profile->refresh();

        $this->assertTrue($profile->is_published);
        $this->assertNotNull($profile->profile_completed_at);
        $this->assertNotNull($profile->published_at);
        Storage::disk('public')->assertExists($profile->logo_path);

        $this->get(route('designers.show', $profile))
            ->assertOk()
            ->assertSee('Ayo Stitches')
            ->assertSee('Work with this designer');
    }

    public function test_an_unpublished_storefront_is_not_public(): void
    {
        [, $profile] = $this->approvedDesigner();

        $this->get(route('designers.show', $profile))->assertNotFound();
    }

    /** @return array{User, DesignerProfile} */
    private function approvedDesigner(): array
    {
        $designer = User::factory()->create();
        $administrator = User::factory()->administrator()->create();
        $application = app(SubmitDesignerApplication::class)->handle($designer, [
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

        $profile = $this->withPayoutDetails(app(ReviewDesignerApplication::class)->approve($application, $administrator));

        return [$designer, $profile];
    }
}
