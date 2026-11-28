<?php

namespace Tests\Feature\Workspace;

use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;
use Modules\Workspace\Services\Mentions;

class Round17Test extends WorkspaceTestCase
{
    public function test_mention_tokens_resolve_render_and_stay_plain_in_previews(): void
    {
        $maya = $this->user('member', ['name' => 'Maya Das']);
        $leo = $this->user('member', ['name' => 'Leo']);
        $all = collect([$maya, $leo]);
        $body = "Hi @[Maya Das](user:{$maya->id}) and legacy @Leo <b>x</b>";

        $this->assertEqualsCanonicalizing([$maya->id, $leo->id], Mentions::resolve($body, $all)->pluck('id')->all());
        $this->assertSame([], Mentions::resolve("@[Maya Das](user:{$maya->id})", collect([$leo]))->all());
        $this->assertSame('Hi @Maya Das and legacy @Leo <b>x</b>', Mentions::plain($body));

        $html = Mentions::render($body, $all);
        $this->assertStringContainsString('bg-river-50', $html);
        $this->assertStringNotContainsString('user:', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertSame(2, substr_count($html, 'bg-river-50'));
    }

    public function test_a_renamed_person_is_still_mentioned_by_id_in_chat(): void
    {
        $sender = $this->user('member');
        $target = $this->user('member', ['name' => 'Old Name']);
        $general = Channel::query()->where('slug', 'general')->firstOrFail();

        $this->actingAs($sender)->postJson(route('admin.messages.store', $general), ['body' => "ping @[Old Name](user:{$target->id})"])->assertCreated();
        $target->update(['name' => 'New Name']);

        $note = $target->notifications()->firstOrFail();
        $this->assertSame('mention', $note->data['kind']);
        $this->assertStringContainsString('@Old Name', $note->data['body']);
        $this->assertStringNotContainsString('user:', $note->data['body']);

        $this->actingAs($sender)->getJson(route('admin.messages.poll', $general))
            ->assertJsonPath('messages.0.html', fn ($h) => str_contains($h, '@New Name') && str_contains($h, 'bg-river-50'));
    }

    public function test_chat_and_task_forms_offer_the_mention_options(): void
    {
        $director = $this->user('board_director');
        $maya = $this->user('member', ['name' => 'Maya Das']);
        $general = Channel::query()->where('slug', 'general')->firstOrFail();

        $this->actingAs($director)->get(route('admin.messages.show', $general))->assertOk()->assertSee('data-mentions', false)->assertSee('Maya Das');

        $board = Board::createWithDefaults(['name' => 'B'], $director);
        $board->members()->attach($maya->id);
        $task = $board->tasks()->create(['title' => 'T', 'column_id' => $board->columns()->first()->id, 'position' => 0]);
        $this->actingAs($director)->get(route('admin.tasks.show', $task), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-mentions', false)->assertSee('Maya Das');
    }

    public function test_task_comment_token_mentions_board_members_only(): void
    {
        $director = $this->user('board_director');
        $maya = $this->user('member', ['name' => 'Maya Das']);
        $out = $this->user('member', ['name' => 'Oscar Out']);
        $board = Board::createWithDefaults(['name' => 'B'], $director);
        $board->members()->attach($maya->id);
        $task = $board->tasks()->create(['title' => 'T', 'column_id' => $board->columns()->first()->id, 'position' => 0]);

        $this->actingAs($director)->post(route('admin.tasks.comments.store', $task), ['body' => "@[Maya Das](user:{$maya->id}) @[Oscar Out](user:{$out->id})"])->assertRedirect();

        $this->assertSame('mention', $maya->notifications()->firstOrFail()->data['kind']);
        $this->assertSame(0, $out->notifications()->count());
    }

    public function test_archived_boards_can_be_listed_and_restored_by_managers_only(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $board = Board::createWithDefaults(['name' => 'Old campaign'], $director);
        $board->members()->attach($member->id);

        $this->actingAs($director)->delete(route('admin.boards.destroy', $board))->assertRedirect();
        $this->actingAs($director)->get(route('admin.boards.index'))->assertOk()->assertSee('Archived boards')->assertSee('Restore');
        $this->actingAs($member)->get(route('admin.boards.index'))->assertOk()->assertDontSee('Archived boards');

        $this->actingAs($member)->post(route('admin.boards.restore', $board))->assertForbidden();
        $this->assertNotNull($board->fresh()->archived_at);

        $this->actingAs($director)->post(route('admin.boards.restore', $board))->assertRedirect(route('admin.boards.show', $board));
        $this->assertNull($board->fresh()->archived_at);
        $this->actingAs($member)->get(route('admin.boards.index'))->assertSee('Old campaign');
    }
}
