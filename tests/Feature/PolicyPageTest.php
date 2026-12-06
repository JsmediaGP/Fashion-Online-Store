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

    public function test_the_draft_notice_disappears_in_production(): void
    {
        $this->get(route('policies.terms'))->assertSee('A lawyer must check this wording');

        $this->app->detectEnvironment(fn (): string => 'production');
        $this->get(route('policies.terms'))->assertDontSee('A lawyer must check this wording');
    }

    public function test_the_shop_links_to_every_policy(): void
    {
        $response = $this->get(route('home'));

        foreach (['terms', 'privacy', 'returns', 'help'] as $page) {
            $response->assertSee(route("policies.{$page}"));
        }
    }
}
