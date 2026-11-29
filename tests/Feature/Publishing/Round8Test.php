<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\Article;
use Modules\Publishing\Models\Person;
use Modules\Publishing\Models\PublicIdea;
use Tests\TestCase;

class Round8Test extends TestCase
{
    use RefreshDatabase;

    public function test_eon_page_and_links(): void
    {
        $this->get('/eon')->assertStatus(301)->assertRedirect('/impact/eon');
        $this->get('/impact/eon')->assertOk()->assertSee('How it works')->assertSee('<svg', false)
            ->assertSee(route('hire', ['service' => 'custom-systems-erp']), false)->assertSee('Join the pilot');
    }

    public function test_pilot_link_preselects_service(): void
    {
        $slug = \Modules\CMS\Models\Service::query()->where('slug', 'custom-systems-erp')->value('slug');
        $this->assertSame('custom-systems-erp', $slug);
        $this->get(route('hire', ['service' => $slug]))->assertOk()
            ->assertSee('<option value="custom-systems-erp" selected', false);
        $this->get(route('hire', ['service' => 'bogus']))->assertOk()
            ->assertDontSee('value="bogus"', false);
    }

    public function test_article_has_toc_share_author_and_neighbours(): void
    {
        Article::query()->update(['is_demo' => false]); // demo articles are never public
        $article = Article::query()->visible()->orderBy('published_at')->first();
        $r = $this->get(route('insights.show', $article))->assertOk();
        $r->assertSee('aria-label="Contents"', false)->assertSee('linkedin.com/sharing', false)
            ->assertSee('facebook.com/sharer', false)->assertSee('twitter.com/intent', false)
            ->assertSee('data-copy-link', false)->assertSee($article->author_name);
        $r->assertDontSee('platform.twitter.com', false);
        if (Article::query()->visible()->count() > 1) {
            $r->assertSee('rel="next"', false);
        }
    }

    public function test_gallery_lists_library_photos_with_captions(): void
    {
        $r = $this->get('/gallery')->assertOk();
        $r->assertSee('data-lightbox', false)->assertSee('data-lb', false)->assertSee('data-caption=', false);
        $this->assertCount(count(config('publishing.library')), $r->viewData('photos'));
    }

    public function test_search_groups_results(): void
    {
        $idea = PublicIdea::query()->visible()->first();
        $r = $this->get(route('search', ['q' => $idea->title]))->assertOk();
        $r->assertSee('Ideas')->assertSee($idea->title);
        $p = Person::query()->published()->first();
        $this->get(route('search', ['q' => $p->name]))->assertOk()->assertSee('People')->assertSee(route('people.show', $p), false);
        $this->get(route('search', ['q' => 'ERP']))->assertOk()->assertSee('Business Systems');
        $this->get(route('search', ['q' => 'a']))->assertOk()->assertSee('at least two letters');
        $this->get(route('search', ['q' => 'zzzqqq']))->assertOk()->assertSee('No results');
    }
}
