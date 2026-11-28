<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_is_redirected_from_the_dashboard_to_the_marketplace(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('home'));
    }

    public function test_designer_is_redirected_to_their_studio(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)
            ->get(route('dashboard'))
            ->assertRedirect(route('designer.studio'));
    }
}
