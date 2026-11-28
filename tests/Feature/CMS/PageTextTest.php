<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\CMS\Models\TextOverride;
use Modules\CMS\Support\TextOverrides;
use Modules\CMS\Support\TextScanner;
use Tests\TestCase;

class PageTextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cms.text_overrides' => true]);
        TextOverrides::flush();
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_public_pages_record_their_text_automatically(): void
    {
        $this->get('/')->assertOk();

        $this->assertGreaterThan(20, TextOverride::query()->count());
        $this->assertTrue(TextOverride::query()->where('kind', 'title')->where('page', '/')->exists());
        $this->assertTrue(TextOverride::query()->where('kind', 'description')->exists());
        $this->assertTrue(TextOverride::query()->where('original', 'like', 'We research problems%')->exists() || TextOverride::query()->where('original', 'like', '%engineer the solutions%')->exists());
    }

    public function test_a_saved_replacement_changes_the_public_page_and_reset_restores_it(): void
    {
        $this->get('/')->assertOk();
        $row = TextOverride::query()->where('kind', 'text')->where('original', 'Work with us')->firstOrFail();

        $admin = $this->actingAsRole('editor');
        $this->put(route('admin.page-text.update', $row), ['replacement' => 'Join our mission <b>now</b>'])->assertRedirect();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Join our mission &lt;b&gt;now&lt;/b&gt;', $html, 'replacement is escaped');
        $this->assertStringNotContainsString('>Work with us<', $html);

        $this->delete(route('admin.page-text.reset', $row))->assertRedirect();
        $this->assertStringContainsString('Work with us', $this->get('/')->getContent());
    }

    public function test_seo_title_and_meta_description_are_editable(): void
    {
        $this->get('/about')->assertOk();
        $title = TextOverride::query()->where('kind', 'title')->where('page', '/about')->firstOrFail();
        $desc = TextOverride::query()->where('kind', 'description')->where('page', '/about')->firstOrFail();

        $this->actingAsRole('editor');
        $this->put(route('admin.page-text.update', $title), ['replacement' => 'Custom About Title'])->assertRedirect();
        $this->put(route('admin.page-text.update', $desc), ['replacement' => 'Custom about description for search.'])->assertRedirect();

        $html = $this->get('/about')->getContent();
        $this->assertStringContainsString('<title>Custom About Title</title>', preg_replace('/<title>\s*/', '<title>', preg_replace('/\s*<\/title>/', '</title>', $html)));
        $this->assertStringContainsString('content="Custom about description for search."', $html);
    }

    public function test_bangla_pages_are_covered_and_images_can_be_replaced(): void
    {
        Storage::fake('public');
        $this->get('/bn')->assertOk();
        $this->assertTrue(TextOverride::query()->where('locale', 'bn')->exists());

        $this->get('/')->assertOk();
        $icon = TextOverride::query()->where('kind', 'image')->first();
        $this->assertNotNull($icon, 'favicons / images are listed');

        $this->actingAsRole('editor');
        $this->put(route('admin.page-text.update', $icon), ['image' => UploadedFile::fake()->image('new.png', 64, 64)])->assertRedirect();
        $this->assertStringContainsString('/storage/site/', (string) $icon->fresh()->replacement);
    }

    public function test_only_content_managers_can_edit_and_admin_pages_are_untouched(): void
    {
        $this->get('/')->assertOk();
        $row = TextOverride::query()->firstOrFail();

        $this->actingAsRole('reviewer');
        $this->put(route('admin.page-text.update', $row), ['replacement' => 'x'])->assertForbidden();
        $this->get(route('admin.page-text.index'))->assertForbidden();

        $this->actingAsRole('editor');
        $row->update(['replacement' => 'Hijacked']);
        TextOverrides::flush();
        $this->get(route('admin.page-text.index'))->assertOk()->assertSee('Page text');
    }

    public function test_scanner_visits_static_pages_and_lists_their_text(): void
    {
        $paths = app(TextScanner::class)->paths();
        $this->assertContains('/about', $paths);
        $this->assertContains('/bn/about', $paths);
        $this->assertNotContains('/admin', $paths);

        $this->actingAsRole('editor');
        $this->post(route('admin.page-text.scan'))->assertRedirect()->assertSessionHas('success');
        $this->assertGreaterThan(100, TextOverride::query()->count());
        $this->assertGreaterThan(5, TextOverride::query()->distinct()->count('page'));
    }
}
