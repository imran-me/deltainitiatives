<?php

namespace Tests\Feature\Core;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\CMS\Seeders\CMSSeeder;
use Modules\Publishing\Models\CaseStudy;
use Modules\Talent\Models\Talent;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Each en/bn pair links both ways, straight to a page that answers 200, and the header switch agrees. */
class LanguageLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CMSSeeder::class);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function pairs(): array
    {
        return [
            'home' => ['/', '/bn'],
            'about' => ['/about', '/bn/about'],
            'ideas' => ['/ideas', '/bn/ideas'],
            'insights' => ['/insights', '/bn/insights'],
            'partners' => ['/partners', '/bn/partners'],
            'submit' => ['/submit-an-idea', '/bn/submit-an-idea'],
            'verify' => ['/verify', '/bn/verify'],
            'services' => ['/services', '/bn/services'],
            'feed' => ['/feed', '/bn/feed'],
            'talent' => ['/talent', '/bn/talent'],
            'talent join' => ['/talent/join', '/bn/talent/join'],
            'eon' => ['/impact/eon', '/bn/eon'],
        ];
    }

    #[DataProvider('pairs')]
    public function test_pair_links_both_ways_to_the_final_url(string $en, string $bn): void
    {
        $this->assertPair($en, $bn);
    }

    public function test_talent_profiles_link_to_the_same_profile_in_the_other_language(): void
    {
        $talent = $this->talent();

        $this->assertPair('/talent/'.$talent->slug, '/bn/talent/'.$talent->slug);
    }

    public function test_missing_or_hidden_pages_advertise_no_twin(): void
    {
        $hidden = $this->talent(['slug' => 'hidden-talent', 'is_public' => false]);
        CaseStudy::query()->where('slug', 'eon')->update(['is_published' => false]);

        foreach (['/talent/'.$hidden->slug, '/bn/talent/'.$hidden->slug, '/talent/nobody', '/impact/eon', '/impact/nothing'] as $path) {
            app()->setLocale('en');
            $html = $this->get($path)->assertNotFound()->getContent();
            $this->assertStringNotContainsString('<link rel="alternate" hreflang=', $html, $path);
        }
    }

    public function test_the_old_eon_address_still_redirects_to_the_case_study(): void
    {
        $this->get('/eon')->assertStatus(301)->assertRedirect('/impact/eon');
    }

    private function talent(array $over = []): Talent
    {
        return Talent::query()->create(array_merge([
            'slug' => 'test-talent', 'name_en' => 'Test Talent', 'discipline' => 'Design', 'skills' => ['Figma'],
            'availability' => 'project', 'verified_at' => now(), 'photo_consent_at' => now(), 'is_public' => true,
        ], $over));
    }

    private function assertPair(string $en, string $bn): void
    {
        $urls = ['en' => url($en), 'bn' => url($bn)];

        foreach (['en' => $en, 'bn' => $bn] as $locale => $path) {
            app()->setLocale('en'); // a /bn request leaves the shared test app in Bangla
            $html = $this->get($path)->assertOk()->getContent(); // 200, so the link targets are not redirects

            preg_match_all('/<link rel="alternate" hreflang="([a-z-]+)" href="([^"]+)">/', $html, $m);
            $this->assertEquals($urls + ['x-default' => $urls['en']], array_combine($m[1], $m[2]), $path);

            // Header switch (desktop and phone menu): only the other language, same URL as hreflang.
            $other = $locale === 'en' ? 'bn' : 'en';
            $header = substr($html, (int) strpos($html, '<header class="site-header"'));
            $header = substr($header, 0, (int) strpos($header, '</header>'));
            preg_match_all('/<a href="([^"]+)" hreflang="([a-z]+)"/', $header, $s);
            $this->assertSame([$urls[$other], $urls[$other]], $s[1], $path);
            $this->assertSame([$other, $other], $s[2], $path);
        }
    }
}
