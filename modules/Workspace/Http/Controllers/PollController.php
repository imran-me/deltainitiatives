<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Poll;
use Modules\Workspace\Services\Notifier;

class PollController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        Poll::query()->whereNull('closed_at')->where('deadline_at', '<=', now())->get()->each->finalize();

        $polls = Poll::query()->visibleTo($user)->latest('deadline_at')->get();

        return view('workspace::polls.index', [
            'open' => $polls->filter->isOpen(),
            'closed' => $polls->reject->isOpen(),
            'votedIds' => $user->id ? \Modules\Workspace\Models\PollVote::query()->where('user_id', $user->id)->pluck('poll_id')->all() : [],
        ]);
    }

    public function create(): View
    {
        return view('workspace::polls.form', ['people' => $this->voters(), 'roles' => $this->votingRoles(), 'counts' => $this->voters()->countBy('role')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => ['required', Rule::in(['resolution', 'poll'])],
            'options' => ['nullable', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(['role', 'users'])],
            'audience_role' => ['nullable', 'required_if:audience,role', Rule::in(array_keys($this->votingRoles()))],
            'voters' => ['nullable', 'required_if:audience,users', 'array'],
            'voters.*' => ['integer', 'exists:users,id'],
            'deadline_at' => ['required', 'date'],
            'quorum' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ], [
            'audience_role.required_if' => 'Choose who can vote.',
            'voters.required_if' => 'Choose at least one person who can vote.',
        ]);

        $deadline = Carbon::parse($data['deadline_at'], 'Asia/Dhaka')->utc();
        if ($deadline->isPast()) {
            throw ValidationException::withMessages(['deadline_at' => 'The deadline must be in the future.']);
        }

        $options = $data['type'] === 'resolution'
            ? Poll::RESOLUTION_OPTIONS
            : array_values(array_unique(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 120), explode("\n", (string) ($data['options'] ?? ''))))));
        if ($data['type'] === 'poll' && (count($options) < 2 || count($options) > 8)) {
            throw ValidationException::withMessages(['options' => 'A poll needs between 2 and 8 options, one per line.']);
        }

        $poll = Poll::query()->create([
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'type' => $data['type'], 'options' => $options,
            'audience' => $data['audience'], 'audience_role' => $data['audience'] === 'role' ? $data['audience_role'] : null,
            'deadline_at' => $deadline, 'quorum' => (int) ($data['quorum'] ?? 0), 'created_by' => $request->user()->id,
        ]);

        if ($data['audience'] === 'users') {
            $poll->voters()->sync(User::query()->active()->whereIn('id', $data['voters'] ?? [])->get()->filter(fn ($u) => $u->hasPermission('polls.vote'))->pluck('id'));
        }

        audit('poll.created', $poll, "Created {$poll->type} {$poll->title}");
        $this->notifier->sendMany($poll->eligibleUsers(), 'poll', ucfirst($poll->type).' needs your vote', "{$poll->title}, closes ".dhaka_time($poll->deadline_at), route('admin.polls.show', $poll), $request->user());

        return redirect()->route('admin.polls.show', $poll)->with('success', 'Created and sent to the voters.');
    }

    public function show(Request $request, Poll $poll): View
    {
        $user = $request->user();
        abort_unless($poll->canView($user), 403);
        $poll->finalize();

        $showVotes = $user->can('polls.manage');

        return view('workspace::polls.show', [
            'poll' => $poll,
            'eligible' => $poll->isEligible($user),
            'myVote' => $poll->votes()->where('user_id', $user->id)->value('choice'),
            // Who voted what: co-founders and admins only.
            'votes' => $showVotes ? $poll->votes()->with('user')->get() : collect(),
            'pending' => $showVotes ? $poll->eligibleUsers()->reject(fn ($u) => $poll->votes()->where('user_id', $u->id)->exists()) : collect(),
            'liveCounts' => $showVotes ? $poll->votes()->selectRaw('choice, count(*) c')->groupBy('choice')->pluck('c', 'choice') : collect(),
        ]);
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        $user = $request->user();
        abort_unless($poll->isEligible($user), 403);
        abort_unless($poll->isOpen(), 422, 'Voting has closed.');

        $data = $request->validate(['choice' => ['required', Rule::in($poll->options)]]);
        $poll->votes()->updateOrCreate(['user_id' => $user->id], ['choice' => $data['choice']]);
        audit('poll.voted', $poll, "Voted on {$poll->title}");

        return back()->with('success', 'Your vote is recorded. You can change it until the deadline.');
    }

    public function close(Poll $poll): RedirectResponse
    {
        abort_if($poll->isClosed(), 422);
        $poll->finalize(early: true);
        audit('poll.closed', $poll, "Closed {$poll->title} early");

        return back()->with('success', 'Closed. The result was posted to the Co-founders channel.');
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    protected function voters()
    {
        return User::query()->active()->orderBy('name')->get()->filter(fn (User $u) => $u->hasPermission('polls.vote'));
    }

    /** @return array<string, string> */
    protected function votingRoles(): array
    {
        return collect(config('users.roles'))->filter(fn ($r) => in_array('polls.vote', $r['permissions'], true) || in_array('*', $r['permissions'], true))
            ->map(fn ($r) => $r['label'])
            // Co-founders are first, so they are the default. Super Admin used to be, and then nobody else could vote.
            ->sortBy(fn ($label, $key) => $key !== 'board_director')->all();
    }
}
