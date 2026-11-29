<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\ExpertApplication;
use Modules\Publishing\Models\ServiceRequest;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_hub_and_pages_render_with_real_forms(): void
    {
        // Per-service pages were folded into /services (301); the quote form lives at /hire.
        $this->get(route('services.index'))->assertOk()->assertSee('Get a fixed quote');
        $this->get('/services/business-systems')->assertStatus(301)->assertRedirect('/services/custom-systems-erp');
        $this->get(route('services.expert-network'))->assertStatus(301)->assertRedirect('/services');
        $this->get(route('hire'))->assertOk()->assertSee('action="'.route('hire.store').'"', false);
    }

    public function test_proposal_request_is_stored(): void
    {
        $this->from(route('hire'))->post(route('hire.store'), [
            'service' => 'brand-to-market',
            'engagement_type' => 'project',
            'name' => 'Nadia Karim',
            'organization' => 'River Foods',
            'email' => 'Nadia@Example.org',
            'message' => 'We need a new brand for our export range next year.',
            'consent' => '1',
        ] + $this->formProtection())->assertRedirect(route('hire').'#hire-form')->assertSessionHas('success');

        $request = ServiceRequest::query()->sole();
        $this->assertSame('nadia@example.org', $request->email);
        $this->assertSame('new', $request->status);
    }

    public function test_proposal_validation(): void
    {
        $this->post(route('services.proposal'), ['service' => 'nonsense', 'message' => 'short'] + $this->formProtection())
            ->assertSessionHasErrors(['service', 'name', 'organization', 'email', 'message']);
        $this->assertSame(0, ServiceRequest::query()->count());
    }

    public function test_expert_application_is_stored(): void
    {
        $this->post(route('services.expert'), [
            'name' => 'Dr. Ayesha Rahman',
            'email' => 'ayesha@example.org',
            'field' => 'Water engineering',
            'expertise' => 'Flood modelling and river morphology for twenty years.',
        ] + $this->formProtection())->assertRedirect(route('services.expert-network').'#join');

        $this->assertSame('new', ExpertApplication::query()->sole()->status);
    }

    public function test_requests_are_visible_to_the_inbox_role_only(): void
    {
        ServiceRequest::query()->create(['service' => 'tech-support', 'name' => 'A', 'organization' => 'Delta Test Org', 'email' => 'a@example.org', 'message' => 'Help with our office network please.']);

        $this->actingAsRole('reviewer');
        $this->get(route('admin.resources.index', 'service-requests'))->assertForbidden();

        $this->actingAsRole('community');
        $this->get(route('admin.resources.index', 'service-requests'))->assertOk()->assertSee('Delta Test Org');
    }

    public function test_idea_bank_and_eon_pages_render(): void
    {
        $this->get(route('public-ideas.index'))->assertOk();
        $this->get(route('initiatives.eon'))->assertStatus(301)->assertRedirect('/impact/eon');
        $this->get('/impact/eon')->assertOk()->assertSee('EON');
        $this->get(route('people'))->assertStatus(301)->assertRedirect('/about#team');
    }
}
