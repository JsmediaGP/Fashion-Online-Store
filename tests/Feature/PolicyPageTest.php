<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PolicyPageTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['terms', 'Terms of use'])]
    #[TestWith(['privacy', 'Nigeria Data Protection Act 2023'])]
    #[TestWith(['returns', 'How long you have'])]
    #[TestWith(['help', 'What is the platform fee?'])]
    #[TestWith(['designers', 'Keep every sale on Asonex'])]
    public function test_anyone_can_read_the_policies(string $page, string $text): void
    {
        $this->get(route("policies.{$page}"))->assertOk()->assertSee($text);
        $this->actingAs(User::factory()->administrator()->create())->get(route("policies.{$page}"))->assertOk();
    }

    public function test_policies_show_the_configured_rules(): void
    {
        config(['marketplace.report_hours.ready_to_wear' => 9, 'marketplace.hidden_fault_days' => 11, 'marketplace.platform_fee.percent' => 7.5, 'marketplace.unpaid_order_hours' => 33]);

        $this->get(route('policies.returns'))->assertSee('9 hours after delivery')->assertSee('up to 11 days after delivery');
        $this->get(route('policies.terms'))->assertSee('7.5% of the items')->assertSee('33 hours');
    }

    public function test_the_support_address_is_hidden_until_it_is_set(): void
    {
        config(['marketplace.support_email' => null]);
        $this->get(route('policies.help'))->assertDontSee('mailto:');

        config(['marketplace.support_email' => 'help@asonex.test']);
        $this->get(route('policies.help'))->assertSee('mailto:help@asonex.test', false);
    }

    public function test_business_details_are_shown_only_once_they_are_set(): void
    {
        config(['marketplace.business' => ['name' => null, 'registration' => null, 'address' => null]]);
        $this->get(route('policies.terms'))->assertDontSee('Asonex is run by');

        config(['marketplace.business' => ['name' => 'Asonex Limited', 'registration' => 'RC 1234567', 'address' => '1 Broad Street, Lagos']]);
        $this->get(route('policies.terms'))->assertSee('Asonex is run by Asonex Limited (RC 1234567), 1 Broad Street, Lagos.');
        $this->get(route('policies.privacy'))->assertSee('Our address is 1 Broad Street, Lagos.');
    }

    public function test_the_designer_agreement_shows_its_own_version(): void
    {
        config(['marketplace.policy_version' => '2026-01-01', 'marketplace.designer_agreement_version' => '2026-02-02']);

        $this->get(route('policies.designers'))->assertSee('Version 2026-02-02')->assertDontSee('Version 2026-01-01');
    }

    public function test_the_draft_notice_disappears_in_production(): void
    {
        $this->get(route('policies.terms'))->assertSee('A lawyer must check this wording');

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get(route('policies.terms'))->assertDontSee('A lawyer must check this wording');
    }

    public function test_the_shop_links_to_every_policy(): void
    {
        $response = $this->get(route('home'));

        foreach (['terms', 'privacy', 'returns', 'help', 'designers'] as $page) {
            $response->assertSee(route("policies.{$page}"));
        }
    }
}
