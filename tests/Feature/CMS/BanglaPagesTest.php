<?php

namespace Tests\Feature\CMS;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BanglaPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_bangla_main_pages_render_with_bangla_html_lang(): void
    {
        $this->seed();
        foreach (['', '/about', '/ideas', '/insights', '/partners', '/eon', '/services', '/feed'] as $path) {
            $this->get('/bn'.$path)->assertOk()->assertSee('lang="bn"', false);
        }

        // Retired Bangla pages 301 to the page that replaced them (people -> about#team, research -> ideas).
        $this->get('/bn/people')->assertStatus(301)->assertRedirect('/bn/about#team');
        $this->get('/bn/research')->assertStatus(301)->assertRedirect('/bn/ideas');
    }
}
