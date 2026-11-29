<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\CMS\Models\LegalPage;
use Modules\CMS\Models\Partner;
use Modules\CMS\Seeders\CMSSeeder;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CMSSeeder::class);
    }

    public function test_home_page_renders_every_section(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Engineering Change')
            ->assertSee('Not the wow idea. The one that works.')
            ->assertSee('The Real-Problem Test')
            ->assertSee('From submitted to implemented, in five steps.')
            ->assertSee('The people behind the ideas build for you.')
            ->assertSee('EON: an offline AI business assistant')
            ->assertSee('The Delta Dispatch');
    }

    public function test_about_page_shows_mandate_ethics_governance_and_careers(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('The problem with wow')
            ->assertSee('Δ means change')
            ->assertSee('Four arms, one aim')
            ->assertSee('The rules we keep')
            ->assertSee('The people behind Delta')
            ->assertSee('The credit stays with the person who had the idea');
    }

    public function test_removed_pages_redirect_permanently(): void
    {
        $this->get('/what-we-do')->assertStatus(301)->assertRedirect('/services');
        foreach (['/research' => '/ideas', '/eon' => '/impact/eon', '/initiatives' => '/about', '/press' => '/about', '/events' => '/hackathons', '/people' => '/about#team'] as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect($new);
        }
        $this->get('/initiators')->assertStatus(301)->assertRedirect('/submit-an-idea#recognition');
    }

    public function test_every_v3_static_page_renders(): void
    {
        $names = require base_path('modules/CMS/routes/v3-names.php');
        $this->assertGreaterThanOrEqual(10, count($names));

        foreach ($names as $name) {
            $this->get(route($name))->assertOk()->assertSee('Delta Initiatives');
        }
    }

    public function test_home_never_lists_partners_as_endorsements(): void
    {
        Partner::query()->create(['name' => 'Acme Research Trust', 'permission_confirmed' => true, 'is_published' => true]);
        $this->get('/')->assertDontSee('Acme Research Trust')->assertSee('We list a partner only after an agreement is signed');
    }

    public function test_legal_pages_render_and_unpublished_pages_404(): void
    {
        foreach (['privacy', 'terms', 'contributor-agreement'] as $slug) {
            $this->get('/'.$slug)->assertOk()->assertSee(LegalPage::query()->where('slug', $slug)->value('title'));
        }

        $this->get('/contributor-agreement')->assertSee('Your idea stays yours');

        LegalPage::query()->where('slug', 'terms')->update(['is_published' => false]);
        $this->get('/terms')->assertNotFound();
    }
}
