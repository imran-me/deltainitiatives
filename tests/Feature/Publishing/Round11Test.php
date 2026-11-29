<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Publishing\Models\Person;
use Modules\Users\Models\User;
use Tests\TestCase;

class Round11Test extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_counts_pending_ideas_and_messages(): void
    {
        $this->actingAs(User::factory()->role('admin')->create());
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Pending idea submissions')
            ->assertSee('Pending contact messages');
    }

    public function test_admin_forms_label_category_stage_and_top_contributor(): void
    {
        $this->actingAs(User::factory()->role('admin')->create());
        $this->get(route('admin.resources.create', 'partners'))->assertOk()->assertSee('Partner category');
        $this->get(route('admin.resources.create', 'people'))->assertOk()->assertSee('Top contributor');
        $this->get(route('admin.resources.create', 'public-ideas'))->assertOk()->assertSee('Featured idea')->assertSee('Idea stage');
    }

    public function test_build_assets_get_immutable_cache_headers(): void
    {
        $this->assertStringContainsString('immutable', file_get_contents(public_path('.htaccess')));
    }
}
