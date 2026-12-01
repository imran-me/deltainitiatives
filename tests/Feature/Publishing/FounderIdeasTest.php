<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\Services\SettingsService;
use Modules\Publishing\Models\FounderIdea;
use Modules\Publishing\Models\PublicIdea;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FounderIdeasTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_ideas_page_shows_the_founders_ideas_in_their_own_section(): void
    {
        $html = $this->get('/ideas')->assertOk()
            ->assertSeeInOrder(['id="founder"', 'id="idea-eon"', 'EON', 'id="idea-bhaba-jay"', 'Bhaba Jay'], false)
            ->assertSeeInOrder(['Team EON: Top 20 finalist', 'Idea owner', 'Md Imran Hossain', 'Registered (date from founder)', 'January 2026', 'October 2026'])
            ->assertSee('href="'.url('/impact/eon').'"', false)
            ->assertSee('href="https://www.facebook.com/bhabajay"', false)
            ->getContent();

        // Not judged ideas: nothing that looks like a receipt, a date, a stage or an idea card.
        preg_match('#<section[^>]*id="founder".*?</section>#s', $html, $section);
        $this->assertNotEmpty($section);
        foreach (['idea-id', 'Receipt ID', 'Authored', 'px-strip', 'card idea'] as $word) {
            $this->assertStringNotContainsString($word, $section[0]);
        }
        $this->assertDoesNotMatchRegularExpression('/Every idea here passed/', $html);
        $this->assertSame(0, PublicIdea::query()->withPage()->count(), 'nothing was added to the judged ideas');
    }

    public function test_filters_never_hide_or_count_the_founders_ideas(): void
    {
        $this->get('/ideas?stage=implemented&sdg=4')->assertOk()->assertSee('id="founder"', false);
    }

    public function test_the_bangla_page_waits_for_bangla_text(): void
    {
        $this->get('/bn/ideas')->assertOk()->assertDontSee('id="founder"', false)->assertDontSee('Bhaba Jay');

        // The idea's own text is not enough: all the section's wording must be there too...
        $bangla = ['name_bn' => 'ভাবা যায়!', 'tagline_bn' => 'পরীক্ষার ট্যাগলাইন', 'solution_bn' => 'পরীক্ষার লেখা'];
        FounderIdea::query()->where('slug', 'bhaba-jay')->update($bangla + ['credit_bn' => 'পরীক্ষার নাম']);
        $this->get('/bn/ideas')->assertOk()->assertDontSee('id="founder"', false);

        $words = [...array_keys(FounderIdea::WORDING), 'hero', 'meta'];
        $settings = app(SettingsService::class);
        foreach ($words as $word) {
            $settings->set(['founder_bn_'.$word => 'পরীক্ষা '.$word]);
        }
        $settings->set(['founder_bn_credit' => '  ']);
        $this->get('/bn/ideas')->assertOk()->assertDontSee('id="founder"', false)->assertDontSee('পরীক্ষা hero');
        $settings->set(['founder_bn_credit' => 'পরীক্ষা credit']);

        // ...and an idea never shows without its credit.
        FounderIdea::query()->where('slug', 'eon')->update(['name_bn' => 'ইওন', 'tagline_bn' => 'পরীক্ষা', 'solution_bn' => 'পরীক্ষা', 'credit_bn' => '']);
        $this->get('/bn/ideas')->assertOk()->assertSee('পরীক্ষা hero')->assertSee('পরীক্ষা meta')
            ->assertDontSee('opens in a new tab')->assertDontSee('Read the ERP');
        $this->get('/bn/ideas')->assertOk()->assertSee('id="founder"', false)
            ->assertSee('পরীক্ষার ট্যাগলাইন')->assertDontSee('id="idea-eon"', false);

        // The only English is the exact text behind the fingerprint, marked as English.
        $section = preg_replace('#<pre lang="en">.*?</pre>#s', '', $this->get('/bn/ideas')->getContent());
        $this->assertStringNotContainsString('A Bangla knowledge brand', $section);
    }

    public function test_the_fingerprint_is_real_dated_when_made_and_follows_the_text(): void
    {
        $idea = FounderIdea::query()->where('slug', 'eon')->firstOrFail();
        $this->assertSame(hash('sha256', $idea->fingerprintText()), $idea->fingerprint);
        $this->assertStringContainsString("Owner: Md Imran Hossain\nRegistered (date from founder): January 2026", $idea->fingerprintText());
        $this->assertTrue($idea->fingerprinted_at->isToday(), 'never dated earlier than the day it was made');

        // Anyone can check it: the page shows the value, the day and the exact text.
        $html = $this->get('/ideas')->assertOk()->assertSee($idea->fingerprint)->assertSee('Fingerprint made on')->getContent();
        preg_match_all('#<pre lang="en">(.*?)</pre>#s', $html, $shown);
        $this->assertSame($idea->fingerprint, hash('sha256', html_entity_decode($shown[1][0], ENT_QUOTES)));

        // A change that isn't in the text keeps it; new text gets a new one, dated that day. It can't be typed in.
        $first = $idea->fingerprint;
        $this->travel(3)->days();
        $idea->update(['link_label' => 'Read about EON']);
        $this->assertSame($first, $idea->fresh()->fingerprint);
        $this->assertFalse($idea->fresh()->fingerprinted_at->isToday());
        $idea->update(['tagline' => 'A new summary.']);
        $this->assertNotSame($first, $idea->fresh()->fingerprint);
        $this->assertSame(hash('sha256', $idea->fresh()->fingerprintText()), $idea->fresh()->fingerprint);
        $this->assertTrue($idea->fresh()->fingerprinted_at->isToday());
        $this->assertFalse($idea->isFillable('fingerprint') || $idea->isFillable('fingerprinted_at'));
    }

    public function test_search_finds_them_and_never_links_to_a_missing_idea_page(): void
    {
        $this->get(route('search', ['q' => 'EON']))->assertOk()
            ->assertSee(route('public-ideas.index').'#idea-eon', false)->assertDontSee('/ideas/eon"', false);
        $this->get(route('search', ['q' => 'flood sensor']))->assertOk()->assertDontSee('/ideas/low-cost-flood', false);

        $map = $this->get('/sitemap.xml')->assertOk()->assertSee('/ideas/how-we-judge', false)->getContent();
        preg_match_all('#<loc>([^<]*/ideas/[^<]+)</loc>#', $map, $links);
        foreach ($links[1] as $link) {
            $this->get($link)->assertOk();
        }
    }

    public function test_hidden_ideas_stay_hidden_and_an_empty_list_hides_the_section(): void
    {
        FounderIdea::query()->where('slug', 'eon')->update(['is_published' => false]);
        $this->get('/ideas')->assertOk()->assertDontSee('id="idea-eon"', false)->assertSee('id="idea-bhaba-jay"', false);

        FounderIdea::query()->update(['is_published' => false]);
        $this->get('/ideas')->assertOk()->assertDontSee('id="founder"', false);
    }

    #[DataProvider('links')]
    public function test_only_safe_links_are_shown(string $stored, bool $safe): void
    {
        $idea = new FounderIdea(['link_url' => $stored]);
        $this->assertSame($safe, $idea->href() !== null);
    }

    public static function links(): array
    {
        return [
            'page on this site' => ['/impact/eon', true],
            'https' => ['https://www.facebook.com/bhabajay', true],
            'script' => ['javascript:alert(1)', false],
            'other site without https' => ['//example.com', false],
            'backslash trick' => ['/\\example.com', false],
            'http' => ['http://example.com', false],
            'empty' => ['', false],
        ];
    }

    public function test_an_editor_can_manage_them_and_unsafe_links_are_refused(): void
    {
        $this->actingAsRole('editor');
        $this->get(route('admin.resources.index', 'founder-ideas'))->assertOk()->assertSee('EON')->assertSee('Bhaba Jay');
        $this->get(route('admin.resources.create', 'founder-ideas'))->assertOk();
        $idea = FounderIdea::query()->where('slug', 'bhaba-jay')->firstOrFail();
        $this->get(route('admin.resources.edit', ['founder-ideas', $idea->id]))->assertOk();

        // Saving without a new logo keeps the one it has; the credit can't be removed.
        $same = $idea->only(['name', 'slug', 'tagline', 'solution', 'link_url', 'link_label']) + ['sort_order' => 1, 'is_published' => '1'];
        $this->put(route('admin.resources.update', ['founder-ideas', $idea->id]), $same + ['credit' => ''])->assertSessionHasErrors('credit');
        $this->put(route('admin.resources.update', ['founder-ideas', $idea->id]), $same + ['credit' => 'Md Imran Hossain'])->assertSessionHasNoErrors();
        $this->assertSame(FounderIdea::BHABA_JAY_LOGO, $idea->fresh()->logo_path);

        $new = ['name' => 'Test idea', 'slug' => 'test-idea', 'tagline' => 'A test tagline', 'solution' => 'A test idea.', 'credit' => 'Test Person', 'sort_order' => 5, 'is_published' => '1'];
        $this->post(route('admin.resources.store', 'founder-ideas'), $new + ['link_url' => 'javascript:alert(1)'])->assertSessionHasErrors('link_url');
        $this->assertSame(0, FounderIdea::query()->where('slug', 'test-idea')->count());

        $this->post(route('admin.resources.store', 'founder-ideas'), $new + ['link_url' => '/impact'])->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/ideas')->assertOk()->assertSeeInOrder(['id="idea-bhaba-jay"', 'id="idea-test-idea"'], false);
    }
}
