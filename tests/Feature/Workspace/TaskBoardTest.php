<?php

namespace Tests\Feature\Workspace;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Models\AuditLog;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Task;
use Modules\Workspace\Models\TaskAttachment;

class TaskBoardTest extends WorkspaceTestCase
{
    protected function boardFor(User $owner, array $members = []): Board
    {
        $board = Board::createWithDefaults(['name' => 'Launch plan'], $owner);
        $board->members()->syncWithoutDetaching(collect($members)->pluck('id')->all());

        return $board->load('columns');
    }

    protected function task(Board $board, string $title = 'Write brief', int $col = 0): Task
    {
        return $board->tasks()->create(['title' => $title, 'column_id' => $board->columns[$col]->id, 'position' => 0]);
    }

    public function test_directors_create_boards_with_default_columns_members_cannot(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');

        $this->actingAs($member)->post(route('admin.boards.store'), ['name' => 'Nope'])->assertForbidden();
        $this->actingAs($director)->post(route('admin.boards.store'), ['name' => 'Strategy'])->assertRedirect();

        $board = Board::query()->where('name', 'Strategy')->firstOrFail();
        $this->assertSame(['To do', 'In progress', 'Review', 'Done'], $board->columns->pluck('name')->all());
        $this->assertTrue($board->hasMember($director));
        $this->assertTrue(AuditLog::query()->where('action', 'board.created')->exists());
    }

    public function test_people_only_see_boards_they_belong_to(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $outsider = $this->user('member');
        $board = $this->boardFor($director, [$member]);

        $this->actingAs($member)->get(route('admin.boards.show', $board))->assertOk()->assertSee('Launch plan');
        $this->actingAs($outsider)->get(route('admin.boards.show', $board))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.boards.index'))->assertOk()->assertDontSee('Launch plan');
        $this->actingAs($outsider)->post(route('admin.tasks.store', $board), ['title' => 'x', 'column_id' => $board->columns[0]->id])->assertForbidden();
    }

    public function test_members_cannot_manage_columns_or_members(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $board = $this->boardFor($director, [$member]);

        $this->actingAs($member)->post(route('admin.boards.columns.store', $board), ['name' => 'Blocked'])->assertForbidden();
        $this->actingAs($director)->post(route('admin.boards.columns.store', $board), ['name' => 'Blocked'])->assertRedirect();
        $this->assertTrue($board->columns()->where('name', 'Blocked')->exists());
    }

    public function test_dragging_a_task_persists_column_and_order(): void
    {
        $director = $this->user('board_director');
        $board = $this->boardFor($director);
        $a = $this->task($board, 'A');
        $b = $this->task($board, 'B', 1);
        $done = $board->columns[3];

        $this->actingAs($director)->postJson(route('admin.tasks.move'), [
            'task_id' => $a->id, 'column_id' => $done->id, 'order' => [$a->id],
        ])->assertOk();

        $this->assertSame($done->id, $a->fresh()->column_id);
        $this->assertNotNull($a->fresh()->completed_at, 'moving into a done column completes the task');

        // Reorder within the "In progress" column.
        $c = $this->task($board, 'C', 1);
        $this->actingAs($director)->postJson(route('admin.tasks.move'), [
            'task_id' => $c->id, 'column_id' => $b->column_id, 'order' => [$c->id, $b->id],
        ])->assertOk();
        $this->assertSame(0, $c->fresh()->position);
        $this->assertSame(1, $b->fresh()->position);
        $this->assertTrue(AuditLog::query()->where('action', 'task.moved')->exists());
    }

    public function test_task_move_is_blocked_for_non_members_and_foreign_columns(): void
    {
        $director = $this->user('board_director');
        $outsider = $this->user('member');
        $board = $this->boardFor($director);
        $other = $this->boardFor($director);
        $task = $this->task($board);

        $payload = ['task_id' => $task->id, 'column_id' => $board->columns[1]->id, 'order' => [$task->id]];
        $this->actingAs($outsider)->postJson(route('admin.tasks.move'), $payload)->assertForbidden();

        $payload['column_id'] = $other->columns[0]->id;
        $this->actingAs($director)->postJson(route('admin.tasks.move'), $payload)->assertStatus(422);
        $this->assertSame($board->columns[0]->id, $task->fresh()->column_id);
    }

    public function test_assigning_a_task_notifies_and_pushes_to_the_assignee(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $this->subscribe($member);
        $board = $this->boardFor($director, [$member]);
        $task = $this->task($board);

        $this->actingAs($director)->put(route('admin.tasks.update', $task), [
            'title' => 'Write brief', 'priority' => 'high', 'due_date' => now()->addDay()->toDateString(),
            'labels' => 'press, urgent', 'column_id' => $task->column_id, 'assignees' => [$member->id],
        ])->assertRedirect();

        $task->refresh();
        $this->assertSame(['press', 'urgent'], $task->labels);
        $this->assertTrue($task->assignees->contains($member));
        $this->assertSame('task', $member->notifications()->firstOrFail()->data['kind']);
        $this->assertCount(1, FakePushSender::$sent);
        $this->assertStringContainsString('task='.$task->id, FakePushSender::$sent[0]['payload']['url']);
    }

    public function test_assignees_must_be_board_members(): void
    {
        $director = $this->user('board_director');
        $outsider = $this->user('member');
        $board = $this->boardFor($director);
        $task = $this->task($board);

        $this->actingAs($director)->put(route('admin.tasks.update', $task), [
            'title' => 'x', 'priority' => 'normal', 'column_id' => $task->column_id, 'assignees' => [$outsider->id],
        ])->assertSessionHasErrors('assignees.0');
    }

    public function test_comment_mentions_notify_board_members_only(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member', ['name' => 'Maya Das']);
        $outsider = $this->user('member', ['name' => 'Oscar Out']);
        $board = $this->boardFor($director, [$member]);
        $task = $this->task($board);

        $this->actingAs($director)->post(route('admin.tasks.comments.store', $task), ['body' => 'Maya Das and @Maya Das, also @Oscar Out'])->assertRedirect();

        $this->assertSame('mention', $member->notifications()->firstOrFail()->data['kind']);
        $this->assertSame(0, $outsider->notifications()->count());
        $this->assertSame(1, $task->comments()->count());
    }

    public function test_checklist_and_my_tasks_and_dashboard(): void
    {
        $director = $this->user('board_director');
        $member = $this->user('member');
        $board = $this->boardFor($director, [$member]);
        $task = $this->task($board, 'Prepare slides');
        $task->assignees()->attach($member->id);
        $task->update(['due_date' => now()->addDays(2)]);

        $this->actingAs($member)->post(route('admin.tasks.checklist.store', $task), ['title' => 'Outline'])->assertRedirect();
        $item = $task->checklist()->firstOrFail();
        $this->actingAs($member)->post(route('admin.tasks.checklist.toggle', $item))->assertRedirect();
        $this->assertTrue($item->fresh()->is_done);

        $this->actingAs($member)->get(route('admin.tasks.mine'))->assertOk()->assertSee('Prepare slides');
        $this->actingAs($member)->get(route('admin.dashboard'))->assertOk()->assertSee('Prepare slides')->assertSee('My open tasks');
        $this->actingAs($director)->get(route('admin.tasks.mine'))->assertOk()->assertDontSee('Prepare slides');
    }

    public function test_drawer_fragment_and_attachment_download_respect_board_membership(): void
    {
        Storage::fake('local');
        $director = $this->user('board_director');
        $outsider = $this->user('member');
        $board = $this->boardFor($director);
        $task = $this->task($board, 'Budget');

        $this->actingAs($director)->get(route('admin.tasks.show', $task), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Budget')->assertSee('Sub-tasks');
        $this->actingAs($director)->get(route('admin.tasks.show', $task))->assertRedirect(route('admin.boards.show', [$board, 'task' => $task->id]));

        $this->actingAs($director)->post(route('admin.tasks.attachments.store', $task), ['file' => UploadedFile::fake()->create('budget.xlsx', 10)])->assertRedirect();
        $att = TaskAttachment::query()->firstOrFail();

        $this->actingAs($director)->get(route('admin.tasks.attachments.show', $att))->assertOk();
        $this->actingAs($outsider)->get(route('admin.tasks.attachments.show', $att))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.tasks.show', $task), ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }
}
