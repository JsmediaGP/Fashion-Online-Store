<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_presents_buyer_and_designer_paths(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('FashionHub')
            ->assertSee('Explore collections')
            ->assertSee('Commission a designer')
            ->assertSee('Apply as a designer');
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
