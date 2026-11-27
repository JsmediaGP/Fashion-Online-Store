<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('account.overview'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_can_view_the_professional_account_overview(): void
    {
        $customer = User::factory()->create([
            'name' => 'Amaka Obi',
            'email' => 'amaka@example.com',
        ]);

        $this->actingAs($customer)
            ->get(route('account.overview'))
            ->assertOk()
            ->assertSee('Hello Amaka')
            ->assertSee('My account')
            ->assertSee('amaka@example.com')
            ->assertSee('Personal information')
            ->assertSee('Login & security', escape: false)
            ->assertSee('Shopping cart')
            ->assertSee('Recent orders')
            ->assertSee('You have not placed an order yet')
            ->assertSee('marketplace-search', escape: false)
            ->assertDontSee('Dashboard')
            ->assertDontSee('Designer studio');
    }

    public function test_designer_is_redirected_to_the_management_workspace(): void
    {
        $designer = User::factory()->designer()->create();

        $this->actingAs($designer)
            ->get(route('account.overview'))
            ->assertRedirect(route('dashboard'));
    }
}
