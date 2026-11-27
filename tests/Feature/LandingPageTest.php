<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_the_customer_marketplace(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('FashionHub')
            ->assertSee('Products from Nigerian designers')
            ->assertSee('Ready-to-wear')
            ->assertSee('Made-to-order')
            ->assertSee('Sell on FashionHub');
    }

    public function test_designer_registration_has_a_distinct_onboarding_experience(): void
    {
        $this->get(route('register', ['type' => 'designer']))
            ->assertOk()
            ->assertSee('Build your designer presence')
            ->assertSee('Continue to designer application')
            ->assertDontSee('Sign up with Google');
    }

    public function test_customer_registration_offers_google_signup(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Find fashion made for you')
            ->assertSee('Sign up with Google');
    }
}
