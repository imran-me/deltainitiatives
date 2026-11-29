<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\CMS\Models\Partner;
use Tests\TestCase;

class Round6Test extends TestCase
{
    use RefreshDatabase;

    // Live pages only: /research, /initiatives, /people, /events, /press, /eon and the legacy service slugs now 301 elsewhere.
    private const PAGES = ['/', '/about', '/insights', '/partners', '/feed', '/ideas', '/services', '/hackathons', '/contact', '/impact', '/impact/eon', '/hire', '/talent', '/talent/join', '/bn', '/bn/about', '/bn/ideas', '/bn/partners', '/bn/insights', '/bn/talent'];

    public function test_images_are_lazy_async_sized_and_have_alt_except_the_hero(): void
    {
        foreach (self::PAGES as $path) {
            $r = $this->get($path); if ($r->status() === 404) { $this->fail("$path is 404"); } $html = $r->getContent();
            preg_match_all('/<img\b[^>]*>/s', $html, $m);
            foreach ($m[0] as $tag) {
                $this->assertStringContainsString('decoding="async"', $tag, "$path: $tag");
                $this->assertMatchesRegularExpression('/\swidth="\d+"/', $tag, "$path: $tag");
                $this->assertMatchesRegularExpression('/\sheight="\d+"/', $tag, "$path: $tag");
                $this->assertMatchesRegularExpression('/\salt="[^"]+"/', $tag, "$path: $tag");
                if (! str_contains($tag, 'fetchpriority="high"')) {
                    $this->assertStringContainsString('loading="lazy"', $tag, "$path: $tag");
                }
            }
        }
    }

    public function test_pages_have_one_h1_and_no_skipped_heading_levels(): void
    {
        $bad = [];
        foreach (self::PAGES as $path) {
            $html = $this->get($path)->getContent();
            preg_match_all('/<h([1-6])\b/', $html, $m);
            $levels = array_map('intval', $m[1]);
            if (count(array_keys($levels, 1, true)) !== 1) { $bad[] = "$path h1 count"; }
            $prev = 0;
            foreach ($levels as $l) {
                if ($l > $prev + 1) { $bad[] = "$path h$prev>h$l"; }
                $prev = $l;
            }
        }
        $this->assertSame([], array_values(array_unique($bad)));
    }

    public function test_feed_posts_render_as_cards_with_share_and_totals(): void
    {
        $html = $this->get('/feed')->assertOk()->getContent();
        $this->assertStringContainsString('post-av', $html);
        $this->assertStringContainsString('data-total', $html);
        $this->assertStringContainsString('data-copy-link', $html);
        $this->assertStringNotContainsString('onclick=', $html);
    }

    public function test_404_is_on_brand_with_search_and_links(): void
    {
        $this->get('/no-such-page-xyz')->assertNotFound()
            ->assertSee('type="search"', false)->assertSee(route('public-ideas.index'), false)
            ->assertSee(route('services.index'), false);
    }
}
