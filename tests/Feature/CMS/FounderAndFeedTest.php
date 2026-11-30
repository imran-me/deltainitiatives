<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FounderAndFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_founder_appears_on_people_and_about_pages(): void
    {
        foreach (['/about'] as $url) {
            $this->get($url)->assertOk()->assertSee('Md Imran Hossain')->assertSee('images/people/md-imran-hossain.webp', false);
        }
        $this->get('/about')->assertSee('linkedin.com/in/msgimran', false)->assertSee('Co-founder · Delta Initiatives')->assertDontSee('>Founder ·', false);
        // /bn/about is the full Bangla About page, paired with /about by hreflang.
        $this->get('/bn/about')->assertOk()->assertSee('lang="bn"', false)->assertSee('hreflang="en"', false)
            ->assertSee('চমকের সমস্যা')->assertSee('যিনি নেতৃত্বে')->assertDontSee('শীঘ্রই')
            // Round 23: founder name, role and label in Bangla (name_bn/role_bn set by migration).
            ->assertSee('মো. ইমরান হোসেন')->assertSee('সহ-প্রতিষ্ঠাতা · ডেল্টা ইনিশিয়েটিভস');
        $this->get('/about')->assertSee('hreflang="bn"', false);
        // The people pages moved into the About team section.
        foreach (['/people' => '/about#team', '/bn/people' => '/bn/about#team', '/people/md-imran-hossain' => '/about#team'] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
    }

    public function test_layouts_bust_the_favicon_cache(): void
    {
        $this->get('/')->assertSee('favicon.svg?v=20261128', false)->assertSee('favicon.ico?v=20261128', false)
            ->assertSee('apple-touch-icon.png?v=20261128', false)->assertSee('images/favicon-32.png?v=20261128', false);
        $this->get('/admin/login')->assertOk()->assertSee('favicon.svg?v=20261128', false);
    }

    public function test_feed_shows_the_eon_post_first(): void
    {
        foreach (['/feed', '/bn/feed'] as $url) {
            $html = $this->get($url)->assertOk()->assertSee('Top 20 finalist')->assertSee('images/eon/eon-summit-booth.webp', false)->getContent();
            $this->assertStringNotContainsString('Sample post', substr($html, strpos($html, 'Top 20 finalist') - 2000, 2000));
        }
    }
}
