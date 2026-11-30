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
        $this->get('/about')->assertSee('linkedin.com/in/imranactually', false)->assertDontSee('msgimran', false)
            ->assertSee('facebook.com/imranactually', false)->assertSee('href="https://github.com/imran-me/"', false)->assertSee('>Founder · Delta Initiatives', false)->assertDontSee('Co-founder · Delta Initiatives');
        // /bn/about is the full Bangla About page, paired with /about by hreflang.
        $this->get('/bn/about')->assertOk()->assertSee('lang="bn"', false)->assertSee('hreflang="en"', false)
            ->assertSee('চমকের সমস্যা')->assertSee('যাঁরা ডেল্টা চালান')->assertDontSee('শীঘ্রই')
            // Round 23: founder name, role and label in Bangla (name_bn/role_bn set by migration).
            ->assertSee('মো. ইমরান হোসেন')->assertDontSee('সহ-প্রতিষ্ঠাতা')->assertSee('প্রতিষ্ঠাতা · ডেল্টা ইনিশিয়েটিভস');
        $this->get('/about')->assertSee('hreflang="bn"', false);
        // The people pages moved into the About team section.
        foreach (['/people' => '/about#team', '/bn/people' => '/bn/about#team', '/people/md-imran-hossain' => '/about#team'] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
    }

    public function test_the_founder_keeps_the_main_card_when_a_co_founder_is_listed_first(): void
    {
        \Illuminate\Support\Facades\DB::table('team_members')->insert([
            'name' => 'Test Cofounder', 'role' => 'Co-founder', 'group' => 'team', 'sort_order' => -1,
            'is_published' => true, 'is_demo' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/about')->assertOk()->assertSee('Test Cofounder')
            ->assertSee('>Founder · Delta Initiatives', false)->assertDontSee('Co-founder · Delta Initiatives');
    }

    public function test_the_co_founder_card_shows_photo_role_and_links(): void
    {
        foreach (['/about', '/bn/about'] as $url) {
            $this->get($url)->assertOk()->assertSee('Moriom Binte Habib')->assertSee('Co-founder (Media &amp; Public Affairs)', false)
                ->assertSee('images/people/moriom-binte-habib.webp', false)
                ->assertSee('linkedin.com/in/moriom-binte-habib-265566452', false)
                ->assertSee('github.com/moriombintehabib774', false)
                ->assertSee('facebook.com/share/1BmZMEhMBw/', false)
                ->assertDontSee('mailto:moriom', false);
        }
        $this->assertFileExists(public_path('images/people/moriom-binte-habib.webp'));
    }

    public function test_the_second_co_founder_card_shows_photo_and_four_links(): void
    {
        foreach (['/about', '/bn/about'] as $url) {
            $this->get($url)->assertOk()->assertSee('Nafisa Tabassum Nusrat')
                ->assertSeeInOrder(['Moriom Binte Habib', 'Nafisa Tabassum Nusrat', 'Co-founder (Events & Coordination)'])
                ->assertSee('images/people/nafisa-tabassum-nusrat.webp', false)
                ->assertSee('linkedin.com/in/nafisa-tabassum-nusrat-957a85452', false)
                ->assertSee('github.com/nafisatabassumnusrat', false)
                ->assertSee('facebook.com/nafisa.tabassum.nusrat.2024/', false)
                ->assertSee('nafisa-tabassum-nusrat-upadeted-por.vercel.app', false);
        }
        $this->assertFileExists(public_path('images/people/nafisa-tabassum-nusrat.webp'));
    }

    public function test_the_administration_co_founder_card_shows_photo_and_links(): void
    {
        foreach (['/about', '/bn/about'] as $url) {
            $this->get($url)->assertOk()
                ->assertSeeInOrder(['Nafisa Tabassum Nusrat', 'Md Jobair Hassan', 'Co-founder (Administration)'])
                ->assertSee('images/people/md-jobair-hassan.webp', false)
                ->assertSee('linkedin.com/in/md-jobair-14819529a/', false)
                ->assertSee('github.com/BenMuhammadJobair', false)
                ->assertSee('facebook.com/md.jobair.741513', false);
        }
        $this->assertFileExists(public_path('images/people/md-jobair-hassan.webp'));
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
