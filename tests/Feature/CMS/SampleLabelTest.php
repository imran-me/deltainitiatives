<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\Person;
use Modules\Publishing\Models\PublicIdea;
use Tests\TestCase;

class SampleLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_person_is_flagged_demo(): void
    {
        $this->assertGreaterThan(0, Person::count());
        $this->assertSame(0, Person::where('is_demo', false)->where('slug', '!=', 'md-imran-hossain')->count()); // the founder (round 15) is real
    }

    // Rule (29 Nov redesign): "Sample" chips are gone. Demo people are never shown publicly instead.
    public function test_home_and_about_never_show_demo_people_or_sample_chips(): void
    {
        $demo = Person::where('is_demo', true)->pluck('name');
        $this->assertNotEmpty($demo);

        foreach (['/', '/about', '/bn', '/bn/about'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('class="sample"', $html, "$url shows a Sample chip");
            foreach ($demo as $name) {
                $this->assertStringNotContainsString(e($name), $html, "$url lists demo person $name");
            }
        }
    }

    public function test_people_pages_redirect_to_the_about_team_section(): void
    {
        $this->get('/people')->assertStatus(301)->assertRedirect('/about#team');
        $this->get('/bn/people')->assertStatus(301)->assertRedirect('/bn/about#team');
        foreach (Person::where('is_demo', true)->get() as $p) {
            $this->get('/people/'.$p->slug)->assertStatus(301)->assertRedirect('/about#team');
        }
    }

    public function test_idea_pages_carry_no_sample_chip(): void
    {
        $this->get('/ideas')->assertOk()->assertDontSee('class="sample"', false);
        foreach (PublicIdea::query()->visible()->whereHas('submission', fn ($q) => $q->publiclyVisible())->limit(10)->get() as $idea) {
            $this->get('/ideas/'.$idea->slug)->assertOk()->assertDontSee('class="sample"', false);
        }
    }
}
