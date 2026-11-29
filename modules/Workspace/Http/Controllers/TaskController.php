<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\BoardColumn;
use Modules\Workspace\Models\Task;
use Modules\Workspace\Models\TaskAttachment;
use Modules\Workspace\Models\TaskChecklistItem;
use Modules\Workspace\Models\TaskComment;
use Modules\Workspace\Providers\WorkspaceServiceProvider;
use Modules\Workspace\Services\Mentions;
use Modules\Workspace\Services\Notifier;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    /**
     * Bell + push to everyone involved in a task (assignees and its creator) when SOMEONE ELSE
     * changes it. $skip = users already told something more specific (e.g. "assigned to you").
     */
    protected function notifyChange(Task $task, User $actor, string $what, iterable $skip = []): void
    {
        $skipIds = collect($skip)->map(fn ($u) => $u instanceof User ? $u->id : (int) $u)->all();
        $people = $task->assignees()->get()->push($task->creator)->filter()
            ->unique('id')->reject(fn (User $u) => $u->is($actor) || in_array($u->id, $skipIds, true));
        if ($people->isEmpty()) {
            return;
        }
        $board = $task->board;
        $this->notifier->sendMany($people, 'task', "{$actor->name} {$what}", "DLT-{$task->id} · {$task->title} ({$board->name})",
            route('admin.boards.show', [$board, 'task' => $task->id]));
    }

    /** Inline edit from a board card (EON-style dropdowns): one field at a time, JSON back. */
    public function field(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task->board);
        $board = $task->board;
        $data = $request->validate([
            'field' => ['required', Rule::in(['priority', 'due_date', 'assignees', 'labels', 'title'])],
            'value' => ['nullable'],
        ]);
        $value = $data['value'] ?? null;

        switch ($data['field']) {
            case 'priority':
                abort_unless(array_key_exists((string) $value, Task::PRIORITIES), 422);
                $task->update(['priority' => $value]);
                $task->log($request->user(), 'Set priority to '.Task::PRIORITIES[$value]);
                $this->notifyChange($task, $request->user(), 'set priority to '.Task::PRIORITIES[$value]);
                break;
            case 'due_date':
                $date = $value ? \Illuminate\Support\Carbon::parse((string) $value)->toDateString() : null;
                $task->update(['due_date' => $date]);
                $task->log($request->user(), $date ? "Set due date to {$date}" : 'Cleared the due date');
                $this->notifyChange($task, $request->user(), $date ? 'set the due date to '.$task->due_date->format('j M') : 'cleared the due date');
                break;
            case 'title':
                $title = trim((string) $value);
                abort_if($title === '' || mb_strlen($title) > 255, 422);
                $task->update(['title' => $title]);
                $this->notifyChange($task, $request->user(), 'renamed a task');
                break;
            case 'labels':
                $labels = collect(is_array($value) ? $value : explode(',', (string) $value))
                    ->map(fn ($l) => Str::limit(trim((string) $l), 30, ''))->filter()->unique()->take(10)->values()->all();
                $task->update(['labels' => $labels ?: null]);
                break;
            case 'assignees':
                $ids = collect(is_array($value) ? $value : [])->map(fn ($v) => (int) $v)->all();
                $allowed = $board->members()->pluck('users.id')->all();
                abort_if(array_diff($ids, $allowed), 422);
                $before = $task->assignees()->pluck('users.id')->all();
                $task->assignees()->sync($ids);
                foreach (User::query()->whereIn('id', array_diff($ids, $before))->get() as $user) {
                    $task->log($request->user(), "Assigned {$user->name}");
                    if (! $user->is($request->user())) {
                        $this->notifier->send($user, 'task', 'Task assigned to you', "{$task->title} ({$board->name})", route('admin.boards.show', [$board, 'task' => $task->id]));
                    }
                }
                break;
        }

        return response()->json(['ok' => true]);
    }

    /** EON "Duplicate" from the card menu: same fields, new card right under the original. */
    public function duplicate(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('view', $task->board);
        $copy = $task->replicate(['completed_at']);
        $copy->title = Str::limit('Copy of '.$task->title, 255, '');
        $copy->created_by = $request->user()->id;
        $copy->position = $task->position + 1;
        Task::query()->where('column_id', $task->column_id)->where('position', '>', $task->position)->increment('position');
        $copy->save();
        $copy->assignees()->sync($task->assignees()->pluck('users.id'));
        foreach ($task->checklist as $item) {
            $copy->checklist()->create(['title' => $item->title, 'is_done' => false, 'position' => $item->position]);
        }
        $copy->log($request->user(), "Duplicated from DLT-{$task->id}");

        return response()->json(['ok' => true, 'id' => $copy->id]);
    }

    public function mine(Request $request): View
    {
        $tasks = WorkspaceServiceProvider::openTasksFor($request->user())
            ->with(['board', 'column', 'assignees'])
            ->orderByRaw('due_date is null')->orderBy('due_date')->get();

        return view('workspace::tasks.mine', ['tasks' => $tasks]);
    }

    public function store(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('view', $board);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'column_id' => ['required', 'integer', Rule::exists('board_columns', 'id')->where('board_id', $board->id)],
        ]);

        $column = BoardColumn::query()->findOrFail($data['column_id']);
        $task = $board->tasks()->create([
            'title' => $data['title'], 'column_id' => $column->id, 'created_by' => $request->user()->id,
            'position' => ($column->tasks()->max('position') ?? -1) + 1,
            'completed_at' => $column->is_done ? now() : null,
        ]);
        $task->log($request->user(), 'Created the task');
        audit('task.created', $task, "Created task {$task->title}", ['board' => $board->id]);

        return redirect()->route('admin.boards.show', [$board, 'task' => $task->id]);
    }

    /** Task detail: HTML fragment for the drawer (ajax) or a redirect to the board with the drawer open. */
    public function show(Request $request, Task $task): View|RedirectResponse
    {
        Gate::authorize('view', $task->board);

        if (! $request->ajax()) {
            return redirect()->route('admin.boards.show', [$task->board_id, 'task' => $task->id]);
        }

        $task->load(['assignees', 'checklist', 'comments.user', 'attachments', 'activities.user', 'column', 'creator']);
        $task->board->load(['columns', 'members']);

        return view('workspace::tasks.drawer', ['task' => $task, 'board' => $task->board, 'members' => $task->board->members]);
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->board);
        $board = $task->board;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(array_keys(Task::PRIORITIES))],
            'due_date' => ['nullable', 'date'],
            'labels' => ['nullable', 'string', 'max:300'],
            'column_id' => ['required', 'integer', Rule::exists('board_columns', 'id')->where('board_id', $board->id)],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['integer', Rule::exists('board_members', 'user_id')->where('board_id', $board->id)],
        ]);

        $labels = collect(explode(',', (string) ($data['labels'] ?? '')))->map(fn ($l) => Str::limit(trim($l), 30, ''))->filter()->unique()->take(10)->values()->all();
        $moved = (int) $data['column_id'] !== $task->column_id;
        $column = BoardColumn::query()->find($data['column_id']);

        $task->fill([
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'notes' => $data['notes'] ?? null,
            'priority' => $data['priority'], 'due_date' => $data['due_date'] ?? null, 'labels' => $labels ?: null,
        ]);
        if ($moved) {
            $task->column_id = $column->id;
            $task->position = ($column->tasks()->max('position') ?? -1) + 1;
            $task->completed_at = $column->is_done ? now() : null;
        }
        $task->save();

        $before = $task->assignees()->pluck('users.id')->all();
        $after = array_map('intval', $data['assignees'] ?? []);
        $task->assignees()->sync($after);
        $added = array_diff($after, $before);

        foreach (User::query()->whereIn('id', $added)->get() as $user) {
            $task->log($request->user(), "Assigned {$user->name}");
            if (! $user->is($request->user())) {
                $this->notifier->send($user, 'task', 'Task assigned to you', "{$task->title} ({$board->name})", route('admin.boards.show', [$board, 'task' => $task->id]));
            }
        }
        $moved && $task->log($request->user(), "Moved to {$column->name}");
        $task->log($request->user(), 'Updated the task');
        audit('task.updated', $task, "Updated task {$task->title}");
        $this->notifyChange($task, $request->user(), $moved ? "moved a task to {$column->name}" : 'updated a task', $added);

        return redirect()->route('admin.boards.show', [$board, 'task' => $task->id])->with('success', 'Task saved.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        Gate::authorize('view', $task->board);
        $board = $task->board;
        $this->notifyChange($task, $request->user(), 'deleted a task');
        $task->attachments->each(fn ($a) => Storage::delete($a->path));
        $task->delete();
        audit('task.deleted', null, "Deleted task {$task->title}", ['board' => $board->id]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('admin.boards.show', $board)->with('success', 'Task deleted.');
    }

    /** Drag-and-drop: move a task to a column and persist the order of the destination column. */
    public function move(Request $request): JsonResponse
    {
        $data = $request->validate([
            'task_id' => ['required', 'integer', 'exists:tasks,id'],
            'column_id' => ['required', 'integer', 'exists:board_columns,id'],
            'order' => ['required', 'array', 'max:500'],
            'order.*' => ['integer'],
        ]);

        $task = Task::query()->with('board')->findOrFail($data['task_id']);
        Gate::authorize('view', $task->board);

        $column = BoardColumn::query()->findOrFail($data['column_id']);
        abort_unless($column->board_id === $task->board_id, 422, 'Column belongs to another board.');

        $order = array_values(array_unique(array_map('intval', $data['order'])));
        abort_unless(in_array($task->id, $order, true), 422);
        $valid = Task::query()->where('board_id', $task->board_id)->whereIn('id', $order)->pluck('id')->all();
        abort_unless(count($valid) === count($order), 422, 'Unknown task in order.');

        $from = $task->column;

        foreach ($order as $position => $id) {
            Task::query()->whereKey($id)->update(['column_id' => $column->id, 'position' => $position]);
        }
        $task->forceFill(['completed_at' => $column->is_done ? ($task->completed_at ?? now()) : null])->save();

        if ($from->id !== $column->id) {
            $task->log($request->user(), "Moved from {$from->name} to {$column->name}");
            audit('task.moved', $task, "Moved task {$task->title} to {$column->name}", ['from' => $from->name, 'to' => $column->name]);
            $this->notifyChange($task, $request->user(), $column->is_done ? 'completed a task' : "moved a task to {$column->name}");
        }

        return response()->json(['ok' => true]);
    }

    public function addChecklist(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->board);
        $data = $request->validate(['title' => ['required', 'string', 'max:255']]);
        $task->checklist()->create(['title' => $data['title'], 'position' => ($task->checklist()->max('position') ?? -1) + 1]);

        return $this->back($task);
    }

    public function toggleChecklist(Request $request, TaskChecklistItem $item): RedirectResponse
    {
        $task = Task::query()->findOrFail($item->task_id);
        Gate::authorize('view', $task->board);
        $item->update(['is_done' => ! $item->is_done]);
        if ($item->is_done) {
            $task->log($request->user(), "Finished sub-task: {$item->title}");
            $this->notifyChange($task, $request->user(), 'finished a sub-task: '.Str::limit($item->title, 60));
        }

        return $this->back($task);
    }

    public function destroyChecklist(TaskChecklistItem $item): RedirectResponse
    {
        $task = Task::query()->findOrFail($item->task_id);
        Gate::authorize('view', $task->board);
        $item->delete();

        return $this->back($task);
    }

    public function comment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->board);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);

        $comment = $task->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $task->log($request->user(), 'Commented');

        $members = $task->board->members()->get()->reject(fn ($u) => $u->is($request->user()));
        $mentioned = Mentions::resolve($comment->body, $members);
        $url = route('admin.boards.show', [$task->board_id, 'task' => $task->id]);

        $preview = Mentions::plain($comment->body);
        $this->notifier->sendMany($mentioned, 'mention', "{$request->user()->name} mentioned you on a task", "{$task->title}: {$preview}", $url);
        $this->notifier->sendMany($task->assignees->push($task->creator)->filter()->unique('id')
            ->reject(fn ($u) => $u->is($request->user()) || $mentioned->contains('id', $u->id)), 'task', "{$request->user()->name} commented on {$task->title}", $preview, $url);

        return $this->back($task);
    }

    public function addAttachment(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('view', $task->board);
        $request->validate(['file' => ['required', 'file', 'max:'.config('workspace.attachment_max_kb'), 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,webp,zip']]);

        $file = $request->file('file');
        $task->attachments()->create([
            'user_id' => $request->user()->id, 'path' => $file->store('workspace/tasks'),
            'name' => Str::limit($file->getClientOriginalName(), 200, ''), 'size' => $file->getSize(),
        ]);
        $task->log($request->user(), 'Attached '.$file->getClientOriginalName());
        $this->notifyChange($task, $request->user(), 'attached a file: '.Str::limit($file->getClientOriginalName(), 50));

        return $this->back($task);
    }

    public function attachment(TaskAttachment $attachment): StreamedResponse
    {
        $task = Task::query()->findOrFail($attachment->task_id);
        Gate::authorize('view', $task->board);
        abort_unless(Storage::exists($attachment->path), 404);

        return Storage::download($attachment->path, $attachment->name);
    }

    public function destroyAttachment(Request $request, TaskAttachment $attachment): RedirectResponse
    {
        $task = Task::query()->findOrFail($attachment->task_id);
        Gate::authorize('view', $task->board);
        abort_unless($attachment->user_id === $request->user()->id || $request->user()->can('manage', $task->board), 403);

        Storage::delete($attachment->path);
        $attachment->delete();

        return $this->back($task);
    }

    protected function back(Task $task): RedirectResponse
    {
        return redirect()->route('admin.boards.show', [$task->board_id, 'task' => $task->id]);
    }
}
