<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_who_never_agreed_is_sent_to_the_agreement_page_and_back(): void
    {
        $user = User::factory()->withoutLegalAcceptance()->create();

        $this->actingAs($user)->get(route('account.orders.index'))->assertRedirect(route('legal.accept'));
        $this->actingAs($user)->get(route('legal.accept'))->assertOk()->assertSee('Agree and continue')->assertDontSee('designer agreement');

        $this->actingAs($user)->post(route('legal.accept.store'), ['terms' => '1'])->assertRedirect(route('account.orders.index'));

        $this->assertTrue($user->refresh()->hasAcceptedCurrentTerms());
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'legal.terms_accepted', 'actor_id' => $user->id]);
        $this->actingAs($user)->get(route('account.orders.index'))->assertOk();
    }

    public function test_the_box_must_be_ticked(): void
    {
        $user = User::factory()->withoutLegalAcceptance()->create();

        $this->actingAs($user)->post(route('legal.accept.store'))->assertSessionHasErrors('terms');

        $this->assertNull($user->refresh()->terms_version);
    }

    public function test_a_new_policy_version_must_be_accepted_again(): void
    {
        $user = User::factory()->create();
        config(['marketplace.policy_version' => '2099-01-01']);

        $this->actingAs($user)->get(route('account.orders.index'))->assertRedirect(route('legal.accept'));
        $this->actingAs($user)->get(route('legal.accept'))->assertSee('Our terms have changed');

        $this->actingAs($user)->post(route('legal.accept.store'), ['terms' => '1']);

        $this->assertSame('2099-01-01', $user->refresh()->terms_version);
    }

    public function test_a_designer_must_also_accept_the_designer_agreement(): void
    {
        $designer = User::factory()->designer()->create(['designer_agreement_version' => null, 'designer_agreement_accepted_at' => null]);

        $this->actingAs($designer)->get(route('dashboard'))->assertRedirect(route('legal.accept'));
        $this->actingAs($designer)->post(route('legal.accept.store'))->assertSessionHasErrors('designer_agreement')->assertSessionDoesntHaveErrors('terms');

        $this->actingAs($designer)->post(route('legal.accept.store'), ['designer_agreement' => '1']);

        $this->assertTrue($designer->refresh()->hasAcceptedCurrentDesignerAgreement());
        $this->assertDatabaseHas('audit_logs', ['event' => 'legal.designer_agreement_accepted', 'actor_id' => $designer->id]);
    }

    public function test_the_team_is_never_asked_to_agree(): void
    {
        $administrator = User::factory()->administrator()->withoutLegalAcceptance()->create();

        $this->actingAs($administrator)->get(route('dashboard'))->assertOk();
    }

    public function test_policy_pages_and_sign_out_stay_open_before_agreeing(): void
    {
        $user = User::factory()->withoutLegalAcceptance()->create();

        $this->actingAs($user)->get(route('policies.terms'))->assertOk();
        $this->actingAs($user)->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }
}
