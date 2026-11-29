<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TalentCardTest extends TestCase
{
    use RefreshDatabase;

    private function card(array $over = []): string
    {
        $talent = array_merge([
            'slug' => 'ayesha', 'name_en' => 'Ayesha Rahman', 'discipline' => 'Design', 'skills' => ['Figma'],
            'availability' => 'project', 'verified_at' => now(), 'photo_consent_at' => now(), 'photo' => '/images/people/md-imran-hossain.webp',
        ], $over);

        return Blade::render('<x-ui.talent-card :talent="$talent" />', ['talent' => $talent]);
    }

    public function test_card_is_full_colour_with_a_text_verified_chip_and_no_wedge(): void
    {
        $html = $this->card();
        $this->assertStringContainsString('class="portrait portrait-sq"', $html);
        $this->assertStringContainsString('Verified by Delta', $html);
        $this->assertStringContainsString('person-name', $html);
        $this->assertStringNotContainsString('wedge', $html);
        $this->assertStringNotContainsString('grayscale', $html);
    }

    public function test_hollow_monogram_without_photo_and_hollow_square_when_busy(): void
    {
        $html = $this->card(['photo' => null, 'availability' => 'busy']);
        $this->assertStringContainsString('hollow', $html);
        $this->assertStringContainsString('AR', $html);
        $this->assertStringContainsString('Busy for now', $html);
        $this->assertStringNotContainsString('bg-[var(--px-done)]', $html);
    }

    public function test_talent_page_has_how_hiring_works_paid_box_and_coming_next(): void
    {
        $this->get('/talent')->assertOk()->assertSee('How hiring works')->assertSee('How you get paid')->assertSee('To be published')
            ->assertSee('Coming next: hire a dedicated team monthly');
        $this->get('/bn/talent')->assertOk()->assertSee('নিয়োগ যেভাবে কাজ করে');
    }
}
