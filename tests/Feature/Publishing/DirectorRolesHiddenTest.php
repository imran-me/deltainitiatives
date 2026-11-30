<?php

namespace Tests\Feature\Publishing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The unfilled Director placeholders are hidden from search; a real or edited record is left alone. */
class DirectorRolesHiddenTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $slug, string $name, string $role, string $bio): void
    {
        DB::table('people')->updateOrInsert(['slug' => $slug], [
            'name' => $name, 'kind' => 'team', 'role' => $role, 'bio' => $bio, 'sort_order' => 1,
            'is_published' => true, 'is_demo' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_only_untouched_placeholders_are_hidden(): void
    {
        $this->person('executive-director', 'Executive Director', 'Executive Director', 'Leads the institute. Appointment to be announced.');
        $this->person('director-of-policy', 'Edited Person', 'Director of Policy', 'Edited by an admin.');

        (require base_path('modules/Publishing/database/migrations/2026_12_02_000400_hide_unfilled_director_roles.php'))->up();

        $this->assertFalse((bool) DB::table('people')->where('slug', 'executive-director')->value('is_published'));
        $this->assertTrue((bool) DB::table('people')->where('slug', 'director-of-policy')->value('is_published'));
        $this->get('/search?q=director')->assertOk()->assertDontSee('Executive Director');
    }
}
