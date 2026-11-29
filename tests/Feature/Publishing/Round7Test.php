<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\PublicIdea;
use Tests\TestCase;

class Round7Test extends TestCase
{
    use RefreshDatabase;

    public function test_500_is_standalone(): void
    {
        $html = view('errors.500')->render();
        $this->assertStringContainsString('We hit a snag', $html);
        $this->assertStringContainsString('<!doctype html>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('class="hdr"', $html);
    }

    public function test_home_has_the_five_step_process_and_no_invented_numbers(): void
    {
        $r = $this->get('/')->assertOk();
        $r->assertSee('From submitted to implemented, in five steps.')->assertSee('The Real-Problem Test');
        $r->assertDontSee('>120<', false);
    }

    public function test_submit_page_shows_three_steps_and_keeps_form(): void
    {
        $this->get(route('ideas.create'))->assertOk()
            ->assertSee('data-step', false)->assertSee('Contributor Agreement');
    }
}
