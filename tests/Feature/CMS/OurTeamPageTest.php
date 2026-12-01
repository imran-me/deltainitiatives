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
                ->assertSeeInOrder(['team-card is-founder', 'Moriom Binte Habib', 'Nafisa Tabassum Nusrat', 'Md Jobair Hassan', 'Md Rasel Mia'], false)
                ->assertSee('data-team-filter="Finance &amp; Legal"', false)
                ->assertSee('images/people/md-rasel-mia.webp', false)
                ->assertSee('data-team-filter="Administration"', false)
                ->assertSee('data-team-filter="Media &amp; Public Affairs"', false)
                ->assertSee('id="profile-md-jobair-hassan"', false)
                ->assertSee('linkedin.com/in/imranactually', false)
                ->assertDontSee('Sample Person')->assertDontSee('onclick=', false)
                ->getContent();
            $this->assertSame(1, substr_count($html, 'team-card is-founder'));
            $this->assertSame(5, substr_count($html, 'data-team-open='));
            // Close comes first in every profile window, so it opens at the top with Close on screen.
            $this->assertSame(5, preg_match_all('/<dialog class="team-dialog"[^>]*>\s*<button type="button" class="team-close" data-team-close autofocus/', $html));
        }
    }

    public function test_the_founder_card_has_the_wider_photo_and_the_profile_links_to_the_founders_ideas(): void
    {
        $html = $this->get('/our-team')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'md-imran-hossain-wide.webp'));
        $this->assertStringContainsString('href="'.route('public-ideas.index').'#founder"', $html);
        $this->assertSame(1, substr_count($html, "See founder's ideas"));

        // A new photo uploaded in the admin is used everywhere.
        DB::table('team_members')->where('name', 'Md Imran Hossain')->update(['photo_path' => 'team/new.webp']);
        $this->get('/our-team')->assertOk()->assertDontSee('md-imran-hossain-wide.webp', false)->assertSee('team/new.webp', false);

        DB::table('founder_ideas')->update(['is_published' => false]);
        $this->get('/our-team')->assertOk()->assertDontSee("See founder's ideas", false);
        $this->get('/bn/our-team')->assertOk()->assertDontSee('#founder"', false);
    }

    public function test_english_wording_on_the_bangla_page_is_marked_as_english(): void
    {
        DB::table('team_members')->where('name', 'Md Jobair Hassan')->update(['name_bn' => null, 'role_bn' => null]);
        // English first: the language set by a Bangla request stays on for the rest of a test.
        $this->assertDoesNotMatchRegularExpression('/class="team-name"\s+lang="en"/', $this->get('/our-team')->assertOk()->getContent());
        $html = preg_replace('/\s+/', ' ', $this->get('/bn/our-team')->assertOk()->getContent());
        $this->assertStringContainsString('<span class="team-name" lang="en" >Md Jobair Hassan', $html);
        $this->assertStringContainsString('<bdi lang="en" >Administration</bdi>', $html);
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
