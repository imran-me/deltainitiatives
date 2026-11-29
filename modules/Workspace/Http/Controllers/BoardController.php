<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\BoardColumn;
use Modules\Workspace\Services\Notifier;

class BoardController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $boards = Board::query()->whereNull('archived_at')
            ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->withCount(['tasks', 'members'])->orderBy('name')->get();

        $archived = $user->can('tasks.manage')
            ? Board::query()->whereNotNull('archived_at')->whereHas('members', fn ($q) => $q->where('users.id', $user->id))->orderBy('name')->get()
            : collect();

        return view('workspace::tasks.boards', ['boards' => $boards, 'archived' => $archived]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500']]);

        $board = Board::createWithDefaults($data, $request->user());
        audit('board.created', $board, "Created board {$board->name}");

        return redirect()->route('admin.boards.show', $board)->with('success', 'Board created.');
    }

    public function show(Request $request, Board $board): View
    {
        Gate::authorize('view', $board);

        $board->load(['columns.tasks' => fn ($q) => $q->orderBy('position'), 'members']);
        $board->columns->each(fn ($c) => $c->tasks->load(['assignees', 'checklist'])->loadCount(['comments', 'attachments']));

        return view('workspace::tasks.board', [
            'board' => $board,
            'canManage' => $request->user()->can('manage', $board),
            'candidates' => User::query()->active()->orderBy('name')->get()
                ->filter(fn ($u) => ($u->hasPermission('tasks.use') || $u->isSuperAdmin()) && ! $board->members->contains($u)),
            'openTask' => $request->integer('task') ?: null,
            'boards' => Board::query()->whereNull('archived_at')
                ->whereHas('members', fn ($q) => $q->where('users.id', $request->user()->id))->orderBy('name')->get(['id', 'name']),
            'boardLabels' => $board->tasks()->pluck('labels')->flatten()->filter()->unique()->sort()->values(),
        ]);
    }

    public function update(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('manage', $board);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500']]);
        $board->update($data);
        audit('board.updated', $board, "Updated board {$board->name}");

        return back()->with('success', 'Board updated.');
    }

    public function destroy(Board $board): RedirectResponse
    {
        Gate::authorize('manage', $board);
        $board->update(['archived_at' => now()]);
        audit('board.archived', $board, "Archived board {$board->name}");

        return redirect()->route('admin.boards.index')->with('success', 'Board archived.');
    }

    public function restore(Board $board): RedirectResponse
    {
        Gate::authorize('manage', $board);
        $board->update(['archived_at' => null]);
        audit('board.restored', $board, "Restored board {$board->name}");

        return redirect()->route('admin.boards.show', $board)->with('success', 'Board restored.');
    }

    public function addMember(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('manage', $board);
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);

        $user = User::query()->active()->findOrFail($data['user_id']);
        abort_unless($user->hasPermission('tasks.use'), 422, 'That person does not have task access.');

        $board->members()->syncWithoutDetaching([$user->id]);
        audit('board.member_added', $board, "Added {$user->name} to {$board->name}");
        $this->notifier->send($user, 'task', "Added to board {$board->name}", $request->user()->name.' added you to this board.', route('admin.boards.show', $board));

        return back()->with('success', "{$user->name} added.");
    }

    public function removeMember(Board $board, User $user): RedirectResponse
    {
        Gate::authorize('manage', $board);

        if ($board->members()->count() <= 1) {
            return back()->with('error', 'A board needs at least one member.');
        }

        $board->members()->detach($user->id);
        \DB::table('task_assignees')->where('user_id', $user->id)
            ->whereIn('task_id', $board->tasks()->select('id'))->delete();
        audit('board.member_removed', $board, "Removed {$user->name} from {$board->name}");

        return back()->with('success', "{$user->name} removed.");
    }

    public function storeColumn(Request $request, Board $board): RedirectResponse
    {
        Gate::authorize('manage', $board);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'is_done' => ['nullable', 'boolean']]);

        $board->columns()->create($data + ['position' => ($board->columns()->max('position') ?? -1) + 1]);

        return back()->with('success', 'Column added.');
    }

    public function updateColumn(Request $request, BoardColumn $column): RedirectResponse
    {
        Gate::authorize('manage', $column->board);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'is_done' => ['nullable', 'boolean']]);
        $column->update(['name' => $data['name'], 'is_done' => $request->boolean('is_done')]);

        return back()->with('success', 'Column updated.');
    }

    /** Move a column one place left (-1) or right (+1). */
    public function moveColumn(Request $request, BoardColumn $column): RedirectResponse
    {
        Gate::authorize('manage', $column->board);
        $direction = $request->validate(['direction' => ['required', 'in:-1,1']])['direction'];

        $ids = $column->board->columns()->pluck('id')->values()->all();
        $i = array_search($column->id, $ids, true);
        $j = $i + (int) $direction;

        if (isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $pos => $id) {
                BoardColumn::query()->whereKey($id)->update(['position' => $pos]);
            }
        }

        return back();
    }

    public function destroyColumn(BoardColumn $column): RedirectResponse
    {
        Gate::authorize('manage', $column->board);

        if ($column->tasks()->exists()) {
            return back()->with('error', 'Move or delete the tasks in this column first.');
        }
        if ($column->board->columns()->count() <= 1) {
            return back()->with('error', 'A board needs at least one column.');
        }

        $column->delete();

        return back()->with('success', 'Column removed.');
    }
}
