<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\ServiceRequest;
use Tests\TestCase;

class ServiceCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_page_links_to_the_quote_form(): void
    {
        // The per-service "Talk to us" cards were replaced by the Delta Build page with one quote CTA.
        $html = $this->get('/services')->assertOk()->assertSee('Get a fixed quote')->getContent();
        $this->assertStringContainsString(route('hire'), $html);
    }

    public function test_service_query_preselects_the_form(): void
    {
        $slug = \Modules\CMS\Models\Service::query()->value('slug');
        $this->assertNotNull($slug);
        $html = $this->get('/hire?service='.$slug)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<option[^>]*value="'.preg_quote($slug, '/').'"[^>]*selected/', $html);
    }

    public function test_unknown_service_falls_back(): void
    {
        $html = $this->get('/hire?service=bogus')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('/<option[^>]*value="bogus"/', $html);
    }

    public function test_pages_have_meta_description_and_og(): void
    {
        $html = $this->get('/services')->getContent();
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('class="skip"', $html);
    }
}
