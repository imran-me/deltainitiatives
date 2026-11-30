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
            'people' => $this->teammates($request->user()),
        ]);
    }

    public function show(Request $request, Channel $channel): View
    {
        Gate::authorize('view', $channel);

        $messages = $this->latest($channel);
        Messenger::markRead($channel, $request->user(), (int) $messages->max('id'));

        return view('workspace::messages.show', $this->sidebar($request) + [
            'channel' => $channel->load('members'),
            'messages' => $messages,
            'mentionable' => $channel->audienceUsers(),
            'mentionOptions' => Mentions::options($channel->audienceUsers(), $request->user()),
            'people' => $this->teammates($request->user()),
        ]);
    }

    /** The chat list on its own, so previews, order and unread counts stay fresh without a reload. */
    public function list(Request $request): JsonResponse
    {
        $active = $request->integer('active') ?: null;

        return response()->json(['html' => view('workspace::messages._list', $this->sidebar($request) + [
            'activeId' => $active,
            'people' => $this->teammates($request->user()),
        ])->render()]);
    }

    public function poll(Request $request, Channel $channel): JsonResponse
    {
        Gate::authorize('view', $channel);

        $messages = $this->latest($channel);
        Messenger::markRead($channel, $request->user(), (int) $messages->max('id'));
        $mentionable = $channel->audienceUsers();
        $other = $channel->isDirect() ? $channel->load('members')->otherUser($request->user()) : null;

        return response()->json([
            'presence' => $other ? ['online' => $other->isOnline(), 'label' => $other->presenceLabel()] : null,
            'audience' => $mentionable->reject(fn (User $u) => $u->is($request->user()))->count(),
            'messages' => $messages->map(fn (Message $m) => $m->toPayload($request->user(), $mentionable))->values(),
            'reads' => Messenger::reads($channel, $mentionable, $request->user()),
            'pinned' => $channel->messages()->with('user')->whereNotNull('pinned_at')->latest('pinned_at')->limit(20)->get()
                ->map(fn (Message $m) => ['id' => $m->id, 'author' => $m->user?->name, 'text' => $m->snippet()])->values(),
            'unread_total' => Messenger::unreadTotal($request->user()),
        ]);
    }

    public function store(Request $request, Channel $channel): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $channel);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4000'],
            'reply_to_id' => ['nullable', 'integer', Rule::exists('messages', 'id')->where('channel_id', $channel->id)->whereNull('deleted_at')],
            'file' => ['nullable', 'file', 'max:'.config('workspace.attachment_max_kb'), 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,webp,zip'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        abort_if($body === '' && ! $request->hasFile('file'), 422, 'Write a message or attach a file.');

        $message = new Message(['channel_id' => $channel->id, 'user_id' => $request->user()->id, 'body' => $body ?: null, 'reply_to_id' => $data['reply_to_id'] ?? null]);

        if ($file = $request->file('file')) {
            $message->attachment_path = $file->store('workspace/messages');
            $message->attachment_name = Str::limit($file->getClientOriginalName(), 200, '');
            $message->attachment_size = $file->getSize();
        }

        $message->save();
        Messenger::markRead($channel, $request->user(), $message->id);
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

        // Photos open in the browser; every other file downloads. The type comes from the stored file, not the name.
        $mime = (string) Storage::mimeType($message->attachment_path);
        if (in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return Storage::response($message->attachment_path, null, [
                'Content-Type' => $mime, 'Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff',
            ], 'inline');
        }

        return Storage::download($message->attachment_path, $message->attachment_name);
    }

    /** One reaction per person: the same one again removes it, another one replaces it. */
    public function react(Request $request, Message $message): JsonResponse
    {
        Gate::authorize('view', $message->channel);
        $data = $request->validate(['reaction' => ['required', Rule::in(array_keys(Message::REACTIONS))]]);

        $mine = $message->reactions()->where('user_id', $request->user()->id)->first();
        $mine && $mine->reaction === $data['reaction']
            ? $mine->delete()
            : $message->reactions()->updateOrCreate(['user_id' => $request->user()->id], ['reaction' => $data['reaction']]);

        return response()->json(['ok' => true]);
    }

    /** Anyone in the chat can pin or unpin a message for everyone in it. */
    public function pin(Request $request, Message $message): JsonResponse
    {
        Gate::authorize('view', $message->channel);
        $message->timestamps = false;
        $message->update($message->pinned_at
            ? ['pinned_at' => null, 'pinned_by' => null]
            : ['pinned_at' => now(), 'pinned_by' => $request->user()->id]);

        return response()->json(['pinned' => (bool) $message->pinned_at]);
    }

    /** Copy a message (and its file) into other chats the sender can already use. */
    public function forward(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        Gate::authorize('view', $message->channel);
        $data = $request->validate([
            'channels' => ['nullable', 'array', 'max:10'],
            'channels.*' => ['integer', 'distinct'],
            'users' => ['nullable', 'array', 'max:10'],
            'users.*' => ['integer', 'distinct'],
        ]);

        // Check every target before anything is sent or created.
        $targets = Channel::query()->whereIn('id', $data['channels'] ?? [])->with('members')->get();
        abort_unless($targets->count() === count($data['channels'] ?? []), 404);
        $targets->each(fn (Channel $c) => Gate::authorize('view', $c));
        $people = User::query()->active()->whereIn('id', $data['users'] ?? [])->get()
            ->filter(fn (User $u) => ! $u->is($me) && $u->hasPermission('messages.use'));
        abort_unless($people->count() === count($data['users'] ?? []), 404);
        $targets = $targets->concat($people->map(fn (User $u) => Channel::directBetween($me, $u)->load('members')))->unique('id');
        abort_if($targets->isEmpty() || $targets->count() > 10, 422, 'Choose between 1 and 10 chats.');

        foreach ($targets as $target) {
            $copy = new Message([
                'channel_id' => $target->id, 'user_id' => $me->id, 'is_forwarded' => true,
                // Plain names, so people from the first chat aren't tagged again.
                'body' => $message->body ? str_replace('@', '@\u{2060}', Mentions::plain($message->body)) : null,
            ]);
            if ($message->attachment_path && Storage::exists($message->attachment_path)) {
                $path = 'workspace/messages/'.Str::random(40).'.'.pathinfo($message->attachment_path, PATHINFO_EXTENSION);
                abort_unless(Storage::copy($message->attachment_path, $path), 500);
                $copy->attachment_path = $path;
                $copy->attachment_name = $message->attachment_name;
                $copy->attachment_size = $message->attachment_size;
            }
            abort_if(! $copy->body && ! $copy->attachment_path, 422, 'There is nothing to forward.');
            $copy->save();
            Messenger::markRead($target, $me, $copy->id);
            $this->notifyAudience($target, $copy, $me);
        }

        return response()->json(['sent' => $targets->count()], 201);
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
        if ($channel->space) {
            // A space's chat, board and members always change together.
            $channel->space->syncMembers(array_merge($channel->space->members()->pluck('users.id')->all(), $ids));
        } else {
            $channel->claimReadRows($ids);
            $channel->members()->syncWithoutDetaching($ids);
        }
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
                    'user_id' => $u->id, 'name' => $u->name, 'initials' => initials($u->name), 'photo' => $u->photoUrl(), 'title' => $u->title ?: $u->roleLabel(),
                    'online' => $u->isOnline(),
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

    /** Everyone this person can message. */
    protected function teammates(User $me)
    {
        return User::query()->active()->where('id', '!=', $me->id)->orderBy('name')->get()
            ->filter(fn (User $u) => $u->hasPermission('messages.use'))->values();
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
        return $channel->messages()->with(['user', 'reactions.user', 'replyTo.user'])->latest('id')->limit(100)->get()->reverse()->values();
    }

    /** @return array<string, mixed> */
    protected function sidebar(Request $request): array
    {
        $channels = Messenger::channelsFor($request->user());

        // Messenger-style list: last message per conversation, newest conversation first.
        $lastIds = Message::query()->whereIn('channel_id', $channels->pluck('id'))
            ->selectRaw('MAX(id) as id')->groupBy('channel_id')->pluck('id');
        $last = Message::query()->with('user')->whereIn('id', $lastIds)->get()->keyBy('channel_id');
        $pins = \DB::table('channel_members')->where('user_id', $request->user()->id)->whereNotNull('pinned_at')->pluck('pinned_at', 'channel_id');
        // Pinned chats first, then the newest conversation.
        $conversations = $channels->sortBy([
            fn ($a, $b) => isset($pins[$b->id]) <=> isset($pins[$a->id]),
            fn ($a, $b) => ($last[$b->id]->id ?? 0) <=> ($last[$a->id]->id ?? 0),
        ])->values();

        return [
            'groups' => $channels->reject->isDirect(),
            'directs' => $channels->filter->isDirect(),
            'conversations' => $conversations,
            'lastMessages' => $last,
            'pins' => $pins,
            'unread' => Messenger::unreadByChannel($request->user(), $channels),
        ];
    }
}
