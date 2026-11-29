<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\IdeaPortal\Models\IdeaSubmission;
use Tests\TestCase;

class Round9Test extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_new_pages_but_not_search(): void
    {
        $this->seed();
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/impact', '/hackathons', '/talent/join', '/bn/services', '/bn/talent'] as $p) {
            $this->assertStringContainsString($p.'<', $xml, $p);
        }
        $this->assertStringNotContainsString('/search', $xml);
    }

    public function test_search_is_noindex(): void
    {
        $this->get('/search')->assertOk()->assertSee('noindex', false);
    }

    public function test_atom_feed_and_head_link(): void
    {
        $this->seed();
        $this->get('/insights/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/atom+xml; charset=UTF-8')->assertSee('<feed', false);
        $this->get('/insights')->assertSee('application/atom+xml', false);
    }

    public function test_breadcrumb_jsonld_and_org_only_on_home(): void
    {
        $this->seed();
        $this->get('/hackathons')->assertOk()->assertSee('BreadcrumbList', false)->assertDontSee('ProfessionalService', false);
        $this->get('/')->assertSee('ProfessionalService', false);
    }

    public function test_bangla_parity_pages_and_hreflang(): void
    {
        $this->seed();
        foreach (['/bn/services', '/bn/eon', '/bn/feed'] as $p) {
            $this->get($p)->assertOk()->assertSee('lang="bn"', false)->assertSee('hreflang="en"', false);
        }
        $this->get('/services')->assertSee('hreflang="bn"', false);
        $this->get('/feed')->assertSee('hreflang="bn"', false);
    }

    public function test_careers_press_redirect_and_contact_renders(): void
    {
        $this->seed();
        $this->get('/careers')->assertStatus(301)->assertRedirect('/talent/join');
        $this->get('/press')->assertStatus(301)->assertRedirect('/about');
        $this->get('/talent/join')->assertOk();
        $this->get('/contact')->assertOk()->assertSee('name="topic"', false);
    }

    public function test_home_ideas_count_ignores_samples(): void
    {
        $this->seed();
        $this->assertSame(0, IdeaSubmission::query()->where('is_demo', false)->count());
        $this->get('/')->assertOk()->assertDontSee('Ideas submitted', false);
    }
}
