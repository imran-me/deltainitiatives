<?php

namespace Tests\Feature\Workspace;

use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Task;

/** Bell + push for task changes made by someone else, and the board's People view. */
class TaskActivityAlertsTest extends WorkspaceTestCase
{
    private function setUpBoard(): array
    {
        $director = $this->user('board_director');
        $member = $this->user('member', ['name' => 'Nadia Founder']);
        $board = Board::createWithDefaults(['name' => 'Founders'], $director);
        $board->members()->syncWithoutDetaching([$member->id]);
        $board->load('columns');
        $task = $board->tasks()->create(['title' => 'Draft MoU', 'column_id' => $board->columns[0]->id, 'position' => 0, 'created_by' => $director->id]);
        $task->assignees()->sync([$member->id]);

        return [$director, $member, $board, $task];
    }

    public function test_moving_a_task_alerts_the_assignee_but_not_the_mover(): void
    {
        [$director, $member, $board, $task] = $this->setUpBoard();

        $this->actingAs($director)->postJson(route('admin.tasks.move'), [
            'task_id' => $task->id, 'column_id' => $board->columns[1]->id, 'order' => [$task->id],
        ])->assertOk();

        $note = $member->notifications()->firstOrFail();
        $this->assertSame('task', $note->data['kind']);
        $this->assertStringContainsString('moved a task to In progress', $note->data['title']);
        $this->assertSame(0, $director->notifications()->count());
    }

    public function test_finishing_alerts_the_creator_when_the_assignee_completes_it(): void
    {
        [$director, $member, $board, $task] = $this->setUpBoard();

        $this->actingAs($member)->postJson(route('admin.tasks.move'), [
            'task_id' => $task->id, 'column_id' => $board->columns[3]->id, 'order' => [$task->id],
        ])->assertOk();

        $this->assertStringContainsString('completed a task', $director->notifications()->firstOrFail()->data['title']);
        $this->assertSame(0, $member->notifications()->count());
    }

    public function test_inline_priority_and_due_changes_alert_others(): void
    {
        [$director, $member, , $task] = $this->setUpBoard();

        $this->actingAs($director)->postJson(route('admin.tasks.field', $task), ['field' => 'priority', 'value' => 'urgent'])->assertOk();
        $this->actingAs($director)->postJson(route('admin.tasks.field', $task), ['field' => 'due_date', 'value' => now()->addDays(3)->toDateString()])->assertOk();

        $titles = $member->notifications()->pluck('data')->pluck('title')->implode(' | ');
        $this->assertStringContainsString('set priority to Urgent', $titles);
        $this->assertStringContainsString('set the due date', $titles);
    }

    public function test_comment_reaches_the_creator_too(): void
    {
        [$director, $member, , $task] = $this->setUpBoard();

        $this->actingAs($member)->post(route('admin.tasks.comments.store', $task), ['body' => 'Sent the draft'])->assertRedirect();

        $this->assertStringContainsString('commented on Draft MoU', $director->notifications()->firstOrFail()->data['title']);
    }

    public function test_people_view_shows_who_is_doing_what(): void
    {
        [$director, , $board] = $this->setUpBoard();
        $board->tasks()->create(['title' => 'Book the venue', 'column_id' => $board->columns[0]->id, 'position' => 1]);

        $this->actingAs($director)->get(route('admin.boards.show', $board))->assertOk()
            ->assertSee('People · who is doing what', false)
            ->assertSee('Nadia Founder')
            ->assertSee('Not assigned yet')
            ->assertSee('Book the venue');
    }
}
