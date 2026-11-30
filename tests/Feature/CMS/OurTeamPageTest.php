<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OurTeamPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_shows_real_people_founder_first_with_filters_and_profiles(): void
    {
        DB::table('team_members')->insert([
            'name' => 'Sample Person', 'role' => 'Sample Role', 'group' => 'team', 'sort_order' => -5,
            'is_published' => true, 'is_demo' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (['/our-team' => 'en', '/bn/our-team' => 'bn'] as $url => $lang) {
            $html = $this->get($url)->assertOk()->assertSee('lang="'.$lang.'"', false)
                ->assertSee('hreflang="en"', false)->assertSee('hreflang="bn"', false)
                ->assertSeeInOrder(['team-card is-founder', 'Moriom Binte Habib', 'Nafisa Tabassum Nusrat', 'Md Jobair Hassan'], false)
                ->assertSee('data-team-filter="Administration"', false)
                ->assertSee('data-team-filter="Media &amp; Public Affairs"', false)
                ->assertSee('id="profile-md-jobair-hassan"', false)
                ->assertSee('linkedin.com/in/imranactually', false)
                ->assertDontSee('Sample Person')->assertDontSee('onclick=', false)
                ->getContent();
            $this->assertSame(1, substr_count($html, 'team-card is-founder'));
            $this->assertSame(4, substr_count($html, 'data-team-open='));
        }
    }

    public function test_our_team_is_in_the_menu_and_the_sitemap(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('team.index').'"', false)->assertSee('Our Team');
        $this->get('/bn')->assertOk()->assertSee('href="'.route('bn.team.index').'"', false)->assertSee('আমাদের টিম');
        $this->get('/our-team')->assertSee('aria-current="page"', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee(route('team.index'), false);
    }

    public function test_the_page_still_works_with_nobody_published(): void
    {
        DB::table('team_members')->update(['is_published' => false]);
        $this->get('/our-team')->assertOk()->assertDontSee('data-team-open', false);
    }
}
