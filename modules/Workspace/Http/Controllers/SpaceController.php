<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Space;
use Modules\Workspace\Services\Mentions;
use Modules\Workspace\Services\Messenger;
use Modules\Workspace\Services\Notifier;

/** Group spaces: a team's chat + task board + members on one page. */
class SpaceController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View
    {
        $me = $request->user();

        return view('workspace::spaces.index', [
            'spaces' => Space::query()->for($me)->with(['members', 'board.columns.tasks'])->orderBy('name')->get(),
            'people' => $this->eligible(),
            'canCreate' => $me->can('tasks.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('tasks.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:300'],
            'color' => ['nullable', Rule::in(array_keys(Space::COLORS))],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', Rule::in($this->eligible()->pluck('id')->all())],
        ]);
        $space = Space::open($data, $request->user(), $data['members'] ?? []);
        audit('space.created', $space, "Created space {$space->name}");

        foreach ($space->members->reject(fn ($u) => $u->is($request->user())) as $u) {
            $this->notifier->send($u, 'task', "{$request->user()->name} added you to {$space->name}", 'Group chat and task board are ready.', route('admin.spaces.show', $space));
        }

        return redirect()->route('admin.spaces.show', $space)->with('success', 'Space created with its own group chat and task board.');
    }

    public function show(Request $request, Space $space): View
    {
        $me = $request->user();
        abort_unless($me->isSuperAdmin() || $space->hasMember($me), 403);
        $space->load(['members', 'board.columns.tasks.assignees', 'channel']);

        if ($space->channel) {
            Messenger::markRead($space->channel, $me);
        }

        return view('workspace::spaces.show', [
            'space' => $space,
            'canManage' => $me->isSuperAdmin() || $me->can('tasks.manage') || $space->members->firstWhere('id', $me->id)?->pivot->is_lead,
            'candidates' => $this->eligible()->reject(fn ($u) => $space->members->contains('id', $u->id))->values(),
            'mentionOptions' => $space->channel ? Mentions::options($space->channel->audienceUsers(), $me) : [],
            // For "Forward to" in the shared chat.
            'conversations' => $space->channel ? Messenger::channelsFor($me) : collect(),
            'people' => $space->channel ? User::query()->active()->where('id', '!=', $me->id)->orderBy('name')->get()
                ->filter(fn (User $u) => $u->hasPermission('messages.use'))->values() : collect(),
        ]);
    }

    public function addMember(Request $request, Space $space): RedirectResponse
    {
        $this->authorizeManage($request, $space);
        $data = $request->validate(['user_id' => ['required', 'integer', Rule::in($this->eligible()->pluck('id')->all())]]);
        $space->syncMembers(array_merge($space->members()->pluck('users.id')->all(), [(int) $data['user_id']]));
        $user = User::query()->findOrFail($data['user_id']);
        audit('space.member_added', $space, "Added {$user->name} to {$space->name}");
        $this->notifier->send($user, 'task', "{$request->user()->name} added you to {$space->name}", 'You can now see its group chat and task board.', route('admin.spaces.show', $space));

        return back()->with('success', "{$user->name} joined {$space->name}: chat and board too.");
    }

    public function removeMember(Request $request, Space $space, User $user): RedirectResponse
    {
        $this->authorizeManage($request, $space);
        abort_if($space->members()->count() <= 1, 422, 'A space needs at least one member.');
        $space->syncMembers(array_diff($space->members()->pluck('users.id')->all(), [$user->id]));
        audit('space.member_removed', $space, "Removed {$user->name} from {$space->name}");

        return back()->with('success', "{$user->name} left {$space->name}.");
    }

    protected function authorizeManage(Request $request, Space $space): void
    {
        $me = $request->user();
        $lead = $space->members()->where('users.id', $me->id)->wherePivot('is_lead', true)->exists();
        abort_unless($me->isSuperAdmin() || $me->can('tasks.manage') || $lead, 403);
    }

    protected function eligible()
    {
        return User::query()->active()->orderBy('name')->get()
            ->filter(fn (User $u) => $u->isSuperAdmin() || ($u->hasPermission('tasks.use') && $u->hasPermission('messages.use')))->values();
    }
}
