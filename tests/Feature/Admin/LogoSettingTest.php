<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function payload(array $extra): array
    {
        return $extra + ['site_name' => 'Delta Initiatives'];
    }

    public function test_default_logo_is_the_built_in_mark_and_an_uploaded_png_replaces_it(): void
    {
        Storage::fake('public');
        $this->actingAsRole('super_admin');

        $this->get('/')->assertOk()->assertSee('delta-initiatives-logo.svg', false);

        $this->put(route('admin.settings.update'), $this->payload(['logo_path' => UploadedFile::fake()->image('logo.png', 200, 120)]))->assertRedirect();
        $path = setting('logo_path');
        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);

        $this->get('/')->assertOk()->assertDontSee('delta-initiatives-logo.svg', false)->assertSee('/storage/'.$path, false);

        $this->put(route('admin.settings.update'), $this->payload(['remove_logo_path' => '1']))->assertRedirect();
        $this->assertEmpty(setting('logo_path'));
        $this->get('/')->assertSee('delta-initiatives-logo.svg', false);
    }

    public function test_svg_logos_are_accepted_but_scripts_are_rejected(): void
    {
        Storage::fake('public');
        $this->actingAsRole('super_admin');

        $good = UploadedFile::fake()->createWithContent('mark.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><path d="M0 0h10v10z"/></svg>');
        $this->put(route('admin.settings.update'), $this->payload(['logo_path' => $good]))->assertRedirect();
        $this->assertStringEndsWith('.svg', (string) setting('logo_path'));

        $bad = UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->put(route('admin.settings.update'), $this->payload(['logo_path' => $bad]))->assertSessionHasErrors('logo_path');
    }

    public function test_only_settings_managers_can_change_the_logo(): void
    {
        $this->actingAsRole('editor');
        $this->put(route('admin.settings.update'), $this->payload(['logo_path' => UploadedFile::fake()->image('l.png')]))->assertForbidden();
    }
}
