<?php

namespace Tests\Feature\Workspace;

use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Space;

class KeepBismillahBoardTest extends WorkspaceTestCase
{
    /** Same shape as the live data: an empty space board, and a separate board with the task and extra members. */
    private function scene(): array
    {
        $owner = $this->user('super_admin');
        $mate = $this->user('board_director');
        $old = $this->user('board_director', ['is_active' => false]);
        $space = Space::open(['name' => 'Co-founders Den'], $owner, [$mate->id]);
        $keep = Board::createWithDefaults(['name' => 'Co-founders Den: Task'], $owner);
        $keep->members()->syncWithoutDetaching([$old->id]);
        $keep->load('columns');
        $task = $keep->tasks()->create(['title' => 'Bismillah', 'column_id' => $keep->columns[0]->id, 'position' => 0, 'created_by' => $owner->id]);

        return [$owner, $mate, $old, $space, $keep, $task];
    }

    private function migrateUp(): void
    {
        (require base_path('modules/Workspace/database/migrations/2026_12_02_001050_keep_bismillah_board_for_cofounders_den.php'))->up();
    }

    public function test_the_space_moves_to_the_kept_board_and_the_empty_one_is_archived(): void
    {
        [$owner, $mate, $old, $space, $keep, $task] = $this->scene();
        $emptyId = $space->board_id;

        $this->migrateUp();
        $this->migrateUp(); // running it again changes nothing

        $this->assertSame($keep->id, $space->fresh()->board_id);
        $this->assertNotNull(Board::query()->findOrFail($emptyId)->archived_at);
        $this->assertNull($keep->fresh()->archived_at);
        $this->assertSame($keep->id, $task->fresh()->board_id);
        $this->assertEqualsCanonicalizing([$owner->id, $mate->id], $keep->fresh()->members()->pluck('users.id')->all());
        $this->assertFalse($keep->fresh()->hasMember($old));
        $this->actingAs($mate)->get(route('admin.boards.show', $keep))->assertOk()->assertSee('Bismillah');
    }

    public function test_nothing_changes_when_the_other_board_has_a_task(): void
    {
        [, , $old, $space, $keep] = $this->scene();
        $board = $space->board->load('columns');
        $board->tasks()->create(['title' => 'Real work', 'column_id' => $board->columns[0]->id, 'position' => 0]);

        $this->migrateUp();

        $this->assertSame($board->id, $space->fresh()->board_id);
        $this->assertNull($board->fresh()->archived_at);
        $this->assertTrue($keep->fresh()->hasMember($old));
    }
}
