<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\Channel;
use Modules\Workspace\Models\Message;
use Modules\Workspace\Services\Mentions;
use Modules\Workspace\Services\Messenger;
use Modules\Workspace\Services\Notifier;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageController extends Controller
{
    public function __construct(protected Notifier $notifier) {}

    public function index(Request $request): View|RedirectResponse
    {
        // Messenger-style: the list is the home screen (on a phone the back arrow lands here).
        return view('workspace::messages.show', $this->sidebar($request) + [
            'channel' => null,
            'messages' => collect(),
            'people' => User::query()->active()->orderBy('name')->get()->filter(fn ($u) => $u->hasPermission('messages.use') || $u->isSuperAdmin()),
        ]);
    }

    public function show(Request $request, Channel $channel): View
    {
        Gate::authorize('view', $channel);

        Messenger::markRead($channel, $request->user());
        $messages = $this->latest($channel);

        return view('workspace::messages.show', $this->sidebar($request) + [
            'channel' => $channel->load('members'),
            'messages' => $messages,
            'mentionable' => $channel->audienceUsers(),
            'mentionOptions' => Mentions::options($channel->audienceUsers(), $request->user()),
            'people' => User::query()->active()->orderBy('name')->get()->filter(fn ($u) => $u->hasPermission('messages.use') || $u->isSuperAdmin()),
        ]);
    }

    public function poll(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        Messenger::markRead($channel, $request->user());

        $mentionable = $channel->audienceUsers();

        return response()->json([
            'messages' => $this->latest($channel)->map(fn (Message $m) => $m->toPayload($request->user(), $mentionable))->values(),
            'unread_total' => Messenger::unreadTotal($request->user()),
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $channel);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'file' => ['nullable', 'file', 'max:'.config('workspace.attachment_max_kb'), 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,webp,zip'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        abort_if($body === '' && ! $request->hasFile('file'), 422, 'Write a message or attach a file.');

        $message = new Message(['channel_id' => $channel->id, 'user_id' => $request->user()->id, 'body' => $body ?: null]);

        if ($file = $request->file('file')) {
            $message->attachment_path = $file->store('workspace/messages');
            $message->attachment_name = Str::limit($file->getClientOriginalName(), 200, '');
            $message->attachment_size = $file->getSize();
        }

        $message->save();
        Messenger::markRead($channel, $request->user());
        $this->notifyAudience($channel, $message, $request->user());

        return $request->expectsJson()
            ? response()->json(['id' => $message->id], 201)
            : redirect()->route('admin.messages.show', $channel);
    }

    public function update(Request $request, Message $message): JsonResponse|RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);
        Gate::authorize('view', $message->channel);

        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $message->update(['body' => $data['body'], 'edited_at' => now()]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function destroy(Request $request, Message $message): JsonResponse|RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);

        if ($message->attachment_path) {
            Storage::delete($message->attachment_path);
        }
        $message->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function attachment(Message $message): StreamedResponse
    {
        Gate::authorize('view', $message->channel);
        abort_unless($message->attachment_path && Storage::exists($message->attachment_path), 404);

        return Storage::download($message->attachment_path, $message->attachment_name);
    }

    public function storeChannel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', 'exists:users,id'],
        ]);

        $channel = Channel::query()->create([
            'name' => $data['name'], 'description' => $data['description'] ?? null,
            'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
            'type' => 'channel', 'audience' => 'members', 'created_by' => $request->user()->id,
        ]);
        $channel->members()->sync($this->eligibleIds($data['members'] ?? [], $request->user()));
        audit('channel.created', $channel, "Created channel {$channel->name}");

        return redirect()->route('admin.messages.show', $channel)->with('success', 'Channel created.');
    }

    public function addMembers(Request $request, Channel $channel): RedirectResponse
    {
        Gate::authorize('addMembers', $channel);

        $data = $request->validate(['members' => ['required', 'array'], 'members.*' => ['integer', 'exists:users,id']]);
        $ids = $this->eligibleIds($data['members'], null);
        $channel->claimReadRows($ids);
        $channel->members()->syncWithoutDetaching($ids);
        audit('channel.members_added', $channel, "Added people to {$channel->name}", ['users' => $ids]);

        foreach (User::query()->whereIn('id', $ids)->get() as $user) {
            if (! $user->is($request->user())) {
                $this->notifier->send($user, 'message', "Added to #{$channel->name}", $request->user()->name.' added you to this channel.', route('admin.messages.show', $channel));
            }
        }

        return back()->with('success', 'Members added.');
    }

    public function direct(Request $request, User $user): RedirectResponse|JsonResponse
    {
        abort_if($user->is($request->user()) || ! $user->is_active || ! ($user->hasPermission('messages.use')), 404);
        $channel = Channel::directBetween($request->user(), $user);

        if ($request->wantsJson()) {
            return response()->json(['channel' => $this->widgetChannel($channel, $request->user())]);
        }

        return redirect()->route('admin.messages.show', $channel);
    }

    /** EON-style floating "Messaging" panel: people (online / offline) + groups, as JSON. */
    public function widget(Request $request): JsonResponse
    {
        $me = $request->user();
        $s = $this->sidebar($request);
        $directByUser = $s['directs']->mapWithKeys(fn ($c) => [optional($c->otherUser($me))->id => $c]);

        $people = User::query()->active()->where('id', '!=', $me->id)->orderBy('name')->get()
            ->filter(fn ($u) => $u->hasPermission('messages.use') || $u->isSuperAdmin())
            ->map(function ($u) use ($directByUser, $s) {
                $c = $directByUser[$u->id] ?? null;
                $last = $c ? ($s['lastMessages'][$c->id] ?? null) : null;

                return [
                    'user_id' => $u->id, 'name' => $u->name, 'initials' => initials($u->name), 'title' => $u->title ?: $u->roleLabel(),
                    'online' => (bool) ($u->last_seen_at && $u->last_seen_at->gt(now()->subMinutes(5))),
                    'seen' => $u->last_seen_at ? $u->last_seen_at->diffForHumans(short: true) : null,
                    'channel' => $c?->id, 'unread' => $c ? ($s['unread'][$c->id] ?? 0) : 0,
                    'preview' => $last ? Str::limit(Mentions::plain($last->body) ?: '📎 '.$last->attachment_name, 40) : null,
                    'ts' => $last?->id ?? 0,
                ];
            })->sortByDesc('ts')->values();

        $groups = $s['groups']->map(fn ($c) => $this->widgetChannel($c, $me) + ['unread' => $s['unread'][$c->id] ?? 0])->values();

        return response()->json(['people' => $people, 'groups' => $groups, 'unread_total' => Messenger::unreadTotal($me)]);
    }

    /** @return array<string, mixed> */
    protected function widgetChannel(Channel $c, User $me): array
    {
        return [
            'id' => $c->id, 'name' => $c->titleFor($me), 'direct' => $c->isDirect(),
            'poll' => route('admin.messages.poll', $c), 'send' => route('admin.messages.store', $c), 'url' => route('admin.messages.show', $c),
        ];
    }

    protected function notifyAudience(Channel $channel, Message $message, User $sender): void
    {
        $url = route('admin.messages.show', $channel);
        $preview = Mentions::plain($message->body) ?: 'Sent a file: '.$message->attachment_name;

        if ($channel->isDirect()) {
            $other = $channel->otherUser($sender) ?? $channel->load('members')->otherUser($sender);
            $other && $this->notifier->send($other, 'dm', $sender->name, $preview, $url);

            return;
        }

        $audience = $channel->audienceUsers()->reject(fn (User $u) => $u->is($sender));
        $mentioned = Mentions::resolve((string) $message->body, $audience);

        $this->notifier->sendMany($mentioned, 'mention', "{$sender->name} mentioned you in #{$channel->name}", $preview, $url);
        $this->notifier->sendMany($audience->diff($mentioned), 'message', "#{$channel->name} · {$sender->name}", $preview, $url);
    }

    /** @param array<int, int|string> $ids @return array<int, int> */
    protected function eligibleIds(array $ids, ?User $include): array
    {
        $eligible = User::query()->active()->whereIn('id', $ids)->get()
            ->filter(fn (User $u) => $u->hasPermission('messages.use'))->pluck('id')->all();

        return array_values(array_unique(array_merge($eligible, $include ? [$include->id] : [])));
    }

    protected function latest(Channel $channel)
    {
        return $channel->messages()->with('user')->latest('id')->limit(100)->get()->reverse()->values();
    }

    /** @return array<string, mixed> */
    protected function sidebar(Request $request): array
    {
        $channels = Messenger::channelsFor($request->user());

        // Messenger-style list: last message per conversation, newest conversation first.
        $lastIds = Message::query()->whereIn('channel_id', $channels->pluck('id'))
            ->selectRaw('MAX(id) as id')->groupBy('channel_id')->pluck('id');
        $last = Message::query()->with('user')->whereIn('id', $lastIds)->get()->keyBy('channel_id');
        $conversations = $channels->sortByDesc(fn ($c) => $last[$c->id]->id ?? 0)->values();

        return [
            'groups' => $channels->reject->isDirect(),
            'directs' => $channels->filter->isDirect(),
            'conversations' => $conversations,
            'lastMessages' => $last,
            'unread' => Messenger::unreadByChannel($request->user()),
        ];
    }
}
