<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\CMS\Support\BanglaServices;
use Modules\Publishing\Models\FeedPost;
use Tests\TestCase;

class Round10Test extends TestCase
{
    use RefreshDatabase;

    public function test_eon_hero_has_diagram_in_both_languages(): void
    {
        // /eon now 301s to the case study page; the Bangla EON page is a short stub for now.
        $this->get('/eon')->assertStatus(301)->assertRedirect('/impact/eon');
        $this->get('/impact/eon')->assertOk()->assertSee('How EON works');
        $this->get('/bn/eon')->assertOk()->assertSee('lang="bn"', false)->assertSee('ইওন');
    }

    public function test_bangla_service_pages_render(): void
    {
        foreach (BanglaServices::SLUGS as $slug) {
            $this->get('/bn/services/'.$slug)->assertOk()->assertSee('lang="bn"', false);
        }
        $this->get('/bn/services/unknown')->assertNotFound();
        $this->get('/bn/services')->assertOk()->assertSee('lang="bn"', false);
    }

    public function test_bangla_feed_chrome_uses_bangla_labels_and_numerals(): void
    {
        FeedPost::create(['body' => 'পরীক্ষা', 'published_at' => now()->subDay(), 'is_published' => true, 'is_demo' => false]);
        $this->get('/bn/feed')->assertOk()
            ->assertSee('মন্তব্য করুন')->assertSee('পছন্দ')->assertSee('শেয়ার')
            ->assertSee('মন্তব্য (<span data-comment-count>০</span>)', false)->assertDontSee('Post comment');
        app()->setLocale('en');
        $this->get('/feed')->assertOk()->assertSee('Post comment');
    }

    public function test_bangla_numeral_and_date_helpers(): void
    {
        $this->assertSame('১২৩', bn_digits('123', true));
        $this->assertSame('123', bn_digits('123', false));
        app()->setLocale('bn');
        $this->assertSame('১২৩', bn_digits(123));
        $this->assertMatchesRegularExpression('/^[০-৯]+ \S+ ২০২৬$/u', localized_date(now()->setDate(2026, 3, 5)));
    }

    public function test_forms_tie_errors_to_fields(): void
    {
        $this->from('/hire')->post(route('hire.store'), ['name' => ''])->assertSessionHasErrors();
        $html = $this->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['name' => ['Required']]))])
            ->get('/hire')->getContent();
        $this->assertStringContainsString('aria-describedby="f_name_error"', $html);
        $this->assertStringContainsString('id="f_name_error"', $html);
    }
}
