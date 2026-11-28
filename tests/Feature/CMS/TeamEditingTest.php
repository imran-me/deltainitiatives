<?php

namespace Tests\Feature\CMS;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\CMS\Models\TeamMember;
use Tests\TestCase;

class TeamEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_people_can_be_added_with_bangla_fields_and_a_square_cropped_photo(): void
    {
        Storage::fake('public');
        $this->actingAsRole('editor');

        $this->post(route('admin.resources.store', 'team'), [
            'name' => 'Rahim Uddin', 'role' => 'Advisor', 'group' => 'advisor', 'sort_order' => 0, 'is_published' => 1,
            'name_bn' => 'রহিম উদ্দিন', 'role_bn' => 'উপদেষ্টা', 'bio' => 'English bio', 'bio_bn' => 'বাংলা পরিচিতি',
            'photo_path' => UploadedFile::fake()->image('p.jpg', 1200, 800),
        ])->assertRedirect();

        $member = TeamMember::query()->where('name', 'Rahim Uddin')->firstOrFail();
        $this->assertSame('রহিম উদ্দিন', $member->name_bn);

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($member->photo_path));
        $this->assertSame($w, $h, 'photo is cropped to a square');
        $this->assertLessThanOrEqual(800, $w);

        $this->app->setLocale('bn');
        $this->assertSame('রহিম উদ্দিন', $member->loc('name'));
        $this->assertSame('বাংলা পরিচিতি', $member->loc('bio'));
        $this->app->setLocale('en');
        $this->assertSame('Rahim Uddin', $member->loc('name'));
    }

    public function test_drag_order_is_saved_and_can_hide_a_person(): void
    {
        $this->actingAsRole('editor');
        TeamMember::query()->delete();
        $a = TeamMember::query()->create(['name' => 'A', 'role' => 'x', 'group' => 'team', 'sort_order' => 1, 'is_published' => true]);
        $b = TeamMember::query()->create(['name' => 'B', 'role' => 'x', 'group' => 'team', 'sort_order' => 2, 'is_published' => true]);
        $c = TeamMember::query()->create(['name' => 'C', 'role' => 'x', 'group' => 'team', 'sort_order' => 3, 'is_published' => true]);

        $this->get(route('admin.resources.index', 'team'))->assertOk()->assertSee('data-reorder', false);
        $this->postJson(route('admin.resources.reorder', 'team'), ['ids' => [$c->id, $a->id, $b->id]])->assertOk();

        $this->assertSame([$c->id, $a->id, $b->id], TeamMember::query()->orderBy('sort_order')->pluck('id')->all());

        $b->update(['is_published' => false]);
        $this->get('/about')->assertOk()->assertDontSee('>B<', false);
    }

    public function test_reordering_requires_the_content_permission(): void
    {
        $this->actingAsRole('reviewer');
        $this->postJson(route('admin.resources.reorder', 'team'), ['ids' => [1]])->assertForbidden();
    }
}
