<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Board;
use Modules\Workspace\Models\Document;
use Modules\Workspace\Models\DocumentLink;
use Modules\Workspace\Models\Meeting;
use Modules\Workspace\Models\MeetingAction;
use Modules\Workspace\Services\Notifier;

class MeetingController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View
    {
        $base = Meeting::query()->visibleTo($request->user())->with('creator');

        return view('workspace::meetings.index', [
            'upcoming' => (clone $base)->where('starts_at', '>=', now()->subHours(2))->orderBy('starts_at')->get(),
            'past' => (clone $base)->where('starts_at', '<', now()->subHours(2))->orderByDesc('starts_at')->limit(15)->get(),
        ]);
    }

    public function create(): View
    {
        return view('workspace::meetings.form', ['meeting' => new Meeting(['starts_at' => now()->addDay()->setTime(10, 0)]), 'people' => $this->people()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $meeting = Meeting::query()->create($this->fields($data) + ['created_by' => $request->user()->id]);
        $this->syncChildren($meeting, $data, $request->user());
        audit('meeting.created', $meeting, "Scheduled meeting {$meeting->title}");

        $this->notifier->sendMany($meeting->invitees->reject(fn ($u) => $u->is($request->user())), 'meeting', 'Meeting invitation', "{$meeting->title}, ".dhaka_time($meeting->starts_at), route('admin.meetings.show', $meeting));

        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Meeting scheduled.');
    }

    public function show(Request $request, Meeting $meeting): View
    {
        abort_unless($meeting->canView($request->user()), 403);

        $meeting->load(['agenda', 'actions.assignee', 'invitees', 'creator']);
        $user = $request->user();

        return view('workspace::meetings.show', [
            'meeting' => $meeting,
            'mine' => $meeting->invitees->firstWhere('id', $user->id)?->pivot->rsvp,
            'isInvited' => $meeting->invitees->contains($user),
            'boards' => Board::query()->whereNull('archived_at')->whereHas('members', fn ($q) => $q->where('users.id', $user->id))->orderBy('name')->get(),
            'documents' => $meeting->documents()->filter(fn ($d) => $d->canView($user)),
            'library' => Document::query()->visibleTo($user)->orderBy('title')->get(),
        ]);
    }

    public function edit(Meeting $meeting): View
    {
        return view('workspace::meetings.form', ['meeting' => $meeting->load(['agenda', 'invitees']), 'people' => $this->people()]);
    }

    public function update(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $this->validated($request);
        $timeChanged = $meeting->starts_at->ne($this->utc($data['starts_at']));

        $meeting->update($this->fields($data) + ($timeChanged ? ['reminded_at' => null] : []));
        $this->syncChildren($meeting, $data, $request->user());
        audit('meeting.updated', $meeting, "Updated meeting {$meeting->title}");

        return redirect()->route('admin.meetings.show', $meeting)->with('success', 'Meeting updated.');
    }

    public function rsvp(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $request->validate(['rsvp' => ['required', Rule::in(['yes', 'no', 'maybe'])]]);
        abort_unless($meeting->invitees()->where('users.id', $request->user()->id)->exists(), 403);

        $meeting->invitees()->updateExistingPivot($request->user()->id, ['rsvp' => $data['rsvp'], 'responded_at' => now()]);
        audit('meeting.rsvp', $meeting, "RSVP {$data['rsvp']} to {$meeting->title}");

        return back()->with('success', 'Your reply is saved.');
    }

    public function minutes(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $request->validate(['minutes' => ['nullable', 'string', 'max:20000']]);
        $meeting->update(['minutes' => $data['minutes'] ?? null, 'minutes_by' => $request->user()->id, 'minutes_at' => now()]);
        audit('meeting.minutes', $meeting, "Saved minutes of {$meeting->title}");

        return back()->with('success', 'Minutes saved.');
    }

    public function addAction(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'assignee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'due_date' => ['nullable', 'date'],
        ]);
        $meeting->actions()->create($data);

        return back()->with('success', 'Action item added.');
    }

    /** One click: the action item becomes a task in the first column of a board the user belongs to. */
    public function actionToTask(Request $request, MeetingAction $action): RedirectResponse
    {
        $data = $request->validate(['board_id' => ['required', 'integer', 'exists:boards,id']]);
        abort_if($action->task_id, 422, 'Already turned into a task.');

        $board = Board::query()->findOrFail($data['board_id']);
        Gate::authorize('view', $board);

        $column = $board->columns()->first();
        $task = $board->tasks()->create([
            'title' => $action->title, 'column_id' => $column->id, 'created_by' => $request->user()->id,
            'due_date' => $action->due_date, 'position' => ($column->tasks()->max('position') ?? -1) + 1,
            'description' => "From meeting: {$action->meeting->title} (".dhaka_time($action->meeting->starts_at).')',
        ]);
        $task->log($request->user(), 'Created from a meeting action item');

        if ($action->assignee_id && $board->members()->where('users.id', $action->assignee_id)->exists()) {
            $task->assignees()->attach($action->assignee_id);
            $assignee = User::query()->find($action->assignee_id);
            $assignee && ! $assignee->is($request->user()) && $this->notifier->send($assignee, 'task', 'Task assigned to you', "{$task->title} ({$board->name})", route('admin.boards.show', [$board, 'task' => $task->id]));
        }

        $action->update(['task_id' => $task->id]);
        audit('meeting.action_to_task', $action->meeting, "Turned an action item into a task on {$board->name}", ['task' => $task->id]);

        return redirect()->route('admin.boards.show', [$board, 'task' => $task->id])->with('success', 'Task created from the action item.');
    }

    public function linkDocument(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canView($request->user()), 403);
        $data = $request->validate(['document_id' => ['required', 'integer', 'exists:documents,id']]);
        abort_unless(Document::query()->findOrFail($data['document_id'])->canView($request->user()), 403);

        DocumentLink::query()->firstOrCreate(['document_id' => $data['document_id'], 'linkable_type' => 'meeting', 'linkable_id' => $meeting->id]);

        return back()->with('success', 'Document linked.');
    }

    public function destroy(Meeting $meeting): RedirectResponse
    {
        audit('meeting.deleted', null, "Deleted meeting {$meeting->title}");
        $meeting->delete();

        return redirect()->route('admin.meetings.index')->with('success', 'Meeting deleted.');
    }

    /** @return array<string, mixed> */
    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'url', 'max:500'],
            'invitees' => ['nullable', 'array'],
            'invitees.*' => ['integer', 'exists:users,id'],
            'agenda' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    /** @param array<string, mixed> $data */
    protected function fields(array $data): array
    {
        return [
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'location' => $data['location'] ?? null,
            'online_url' => $data['online_url'] ?? null, 'starts_at' => $this->utc($data['starts_at']),
            'ends_at' => filled($data['ends_at'] ?? null) ? $this->utc($data['ends_at']) : null,
        ];
    }

    /** Form times are Dhaka local time; stored as UTC. */
    protected function utc(string $value): Carbon
    {
        return Carbon::parse($value, 'Asia/Dhaka')->utc();
    }

    /** @param array<string, mixed> $data */
    protected function syncChildren(Meeting $meeting, array $data, User $organiser): void
    {
        $ids = User::query()->active()->whereIn('id', $data['invitees'] ?? [])->get()
            ->filter(fn (User $u) => $u->hasPermission('meetings.use'))->pluck('id')->all();

        // Keep existing RSVPs for people who stay invited.
        $meeting->invitees()->sync($ids);

        $meeting->agenda()->delete();
        foreach (array_values(array_filter(array_map('trim', explode("\n", (string) ($data['agenda'] ?? ''))))) as $i => $line) {
            $meeting->agenda()->create(['title' => mb_substr($line, 0, 255), 'position' => $i]);
        }

        $meeting->load('invitees');
    }

    protected function people()
    {
        return User::query()->active()->orderBy('name')->get()->filter(fn (User $u) => $u->hasPermission('meetings.use'));
    }
}
