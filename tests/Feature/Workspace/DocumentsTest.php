<?php

namespace Tests\Feature\Workspace;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Document;
use Modules\Workspace\Models\Meeting;

class DocumentsTest extends WorkspaceTestCase
{
    protected function upload($user, array $over = []): Document
    {
        $this->actingAs($user)->post(route('admin.documents.store'), $over + [
            'title' => 'Annual plan', 'visibility' => 'everyone', 'file' => UploadedFile::fake()->create('plan.pdf', 30, 'application/pdf'),
        ])->assertRedirect();

        return Document::query()->latest('id')->firstOrFail();
    }

    public function test_upload_creates_version_one_on_the_private_disk_and_new_versions_stack(): void
    {
        Storage::fake('local');
        $member = $this->user('member');
        $doc = $this->upload($member);

        $this->assertSame(1, $doc->versions()->first()->version);
        Storage::disk('local')->assertExists($doc->versions()->first()->path);

        $this->actingAs($member)->post(route('admin.documents.versions.store', $doc), ['file' => UploadedFile::fake()->create('plan-v2.pdf', 40, 'application/pdf'), 'note' => 'Budget updated'])->assertRedirect();
        $this->assertSame([2, 1], $doc->versions()->pluck('version')->all());
        $this->actingAs($member)->get(route('admin.documents.show', $doc))->assertOk()->assertSee('Version 2')->assertSee('Budget updated');

        $other = $this->user('member');
        $this->actingAs($other)->post(route('admin.documents.versions.store', $doc), ['file' => UploadedFile::fake()->create('x.pdf', 5)])->assertForbidden();
    }

    public function test_visibility_everyone_board_and_chosen_people(): void
    {
        Storage::fake('local');
        $director = $this->user('board_director');
        $member = $this->user('member');
        $chosen = $this->user('member');
        $outsider = $this->user('member');

        $all = $this->upload($director, ['title' => 'Public to staff']);
        $board = $this->upload($director, ['title' => 'Board minutes', 'visibility' => 'board']);
        $some = $this->upload($director, ['title' => 'Two person memo', 'visibility' => 'users', 'viewers' => [$chosen->id]]);

        $this->actingAs($member)->get(route('admin.documents.show', $all))->assertOk();
        $this->actingAs($member)->get(route('admin.documents.show', $board))->assertForbidden();
        $this->actingAs($member)->get(route('admin.documents.show', $some))->assertForbidden();
        $this->actingAs($chosen)->get(route('admin.documents.show', $some))->assertOk();
        $this->actingAs($outsider)->get(route('admin.documents.index'))->assertOk()->assertSee('Public to staff')->assertDontSee('Board minutes')->assertDontSee('Two person memo');
        $this->actingAs($director)->get(route('admin.documents.index'))->assertSee('Board minutes');

        $this->actingAs($member)->post(route('admin.documents.store'), ['title' => 'sneaky', 'visibility' => 'board', 'file' => UploadedFile::fake()->create('a.pdf', 5)])->assertForbidden();
    }

    public function test_downloads_are_authorised_per_version(): void
    {
        Storage::fake('local');
        $director = $this->user('board_director');
        $member = $this->user('member');
        $doc = $this->upload($director, ['visibility' => 'board']);
        $version = $doc->versions()->firstOrFail();

        $this->actingAs($director)->get(route('admin.documents.download', $version))->assertOk();
        $this->actingAs($member)->get(route('admin.documents.download', $version))->assertForbidden();
    }

    public function test_documents_link_from_tasks_and_meetings_respecting_access(): void
    {
        Storage::fake('local');
        $director = $this->user('board_director');
        $member = $this->user('member');
        $doc = $this->upload($director, ['title' => 'Linked brief']);
        $secret = $this->upload($director, ['title' => 'Secret', 'visibility' => 'board']);

        $board = Board::createWithDefaults(['name' => 'Ops'], $director);
        $board->members()->attach($member->id);
        $task = $board->tasks()->create(['title' => 'Do it', 'column_id' => $board->columns()->first()->id, 'position' => 0]);

        $this->actingAs($member)->post(route('admin.documents.tasks.link', $task), ['document_id' => $doc->id])->assertRedirect();
        $this->actingAs($member)->post(route('admin.documents.tasks.link', $task), ['document_id' => $secret->id])->assertForbidden();
        $this->actingAs($member)->get(route('admin.tasks.show', $task), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Linked brief')->assertDontSee('Secret');

        $this->actingAs($director)->post(route('admin.meetings.store'), ['title' => 'Review', 'starts_at' => now('Asia/Dhaka')->addDay()->format('Y-m-d\TH:i'), 'invitees' => [$member->id]]);
        $meeting = Meeting::query()->firstOrFail();
        $this->actingAs($director)->post(route('admin.meetings.documents.link', $meeting), ['document_id' => $doc->id])->assertRedirect();
        $this->actingAs($member)->get(route('admin.meetings.show', $meeting))->assertOk()->assertSee('Linked brief');
        $this->actingAs($member)->get(route('admin.documents.show', $doc))->assertOk()->assertSee('Review')->assertSee('Do it');
    }

    public function test_folders_are_for_document_managers_and_filter_the_library(): void
    {
        Storage::fake('local');
        $director = $this->user('board_director');
        $member = $this->user('member');

        $this->actingAs($member)->post(route('admin.documents.folders.store'), ['name' => 'Legal'])->assertForbidden();
        $this->actingAs($director)->post(route('admin.documents.folders.store'), ['name' => 'Legal'])->assertRedirect();
        $folder = \Modules\Workspace\Models\DocFolder::query()->firstOrFail();

        $doc = $this->upload($director, ['title' => 'Registration certificate', 'folder_id' => $folder->id]);
        $this->actingAs($member)->get(route('admin.documents.index'))->assertSee('Legal')->assertDontSee('Registration certificate');
        $this->actingAs($member)->get(route('admin.documents.index', ['folder' => $folder->id]))->assertSee('Registration certificate');
        $this->actingAs($member)->get(route('admin.documents.index', ['q' => 'certificate']))->assertSee('Registration certificate');
    }
}
