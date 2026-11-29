<x-admin::layout :title="$channel ? $channel->titleFor(auth()->user()) : 'Messages'">
    @php
        $me = auth()->user();
        $others = isset($people) ? $people->reject(fn ($p) => $p->is($me)) : collect();
    @endphp

    {{-- Messenger layout: conversation list | chat | (details). Full height, light. --}}
    <div class="-mx-4 -my-8 flex h-[calc(100dvh-4rem)] overflow-hidden border-slate-200 bg-white sm:-mx-6 lg:-mx-10 lg:-my-10 lg:h-dvh" data-messenger>

        {{-- Conversation list --}}
        <aside @class(['w-full shrink-0 flex-col border-r border-slate-200 md:flex md:w-80', 'hidden' => $channel, 'flex' => ! $channel]) aria-label="Conversations">
            <div class="flex items-center justify-between px-4 pb-2 pt-5">
                <h1 class="text-xl font-bold text-slate-900">Chats</h1>
                <button type="button" data-open="new-chat" class="grid size-9 place-items-center rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200" title="New message" aria-label="New message">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </button>
            </div>
            <div class="px-4 pb-2">
                <label class="relative block"><span class="sr-only">Search chats</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" data-chat-search placeholder="Search Messenger" class="w-full rounded-full bg-slate-100 py-2 pl-9 pr-3 text-sm outline-none focus:bg-white focus:ring-2 focus:ring-slate-200">
                </label>
                <div class="mt-2 flex gap-1.5 text-xs font-semibold" role="group" aria-label="Show">
                    @foreach(['all' => 'All', 'unread' => 'Unread', 'groups' => 'Groups', 'people' => 'People'] as $k => $label)
                        <button type="button" data-chat-tab="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}" class="rounded-full px-3 py-1.5 text-slate-600 hover:bg-slate-100 aria-pressed:bg-sky-50 aria-pressed:text-sky-700">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <ul role="list" class="flex-1 overflow-y-auto px-2 pb-4">
                @forelse($conversations as $c)
                    @php
                        $last = $lastMessages[$c->id] ?? null;
                        $title = $c->isDirect() ? $c->titleFor($me) : $c->name;
                        $n = $unread[$c->id] ?? 0;
                        $preview = $last ? (($last->user_id === $me->id ? 'You: ' : ($c->isDirect() ? '' : Str::before((string) $last->user?->name, ' ').': ')).($last->body ? Str::limit(preg_replace('/@\[([^\]]+)\]\(user:\d+\)/', '@$1', $last->body), 48) : '📎 '.$last->attachment_name)) : ($c->isDirect() ? 'Say hello 👋' : 'No messages yet');
                    @endphp
                    <li data-chat-item data-kind="{{ $c->isDirect() ? 'people' : 'groups' }}" data-unread="{{ $n }}" data-name="{{ Str::lower($title) }}">
                        <a href="{{ route('admin.messages.show', $c) }}" @class(['flex items-center gap-3 rounded-xl px-2.5 py-2.5 hover:bg-slate-100', 'bg-sky-50 hover:bg-sky-50' => $channel?->is($c)])>
                            @if($c->isDirect())
                                <x-avatar :name="$title" size="size-12" class="shrink-0 rounded-full text-sm" />
                            @else
                                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-gradient-to-br from-sky-500 to-violet-500 text-lg font-bold text-white">#</span>
                            @endif
                            <span class="min-w-0 flex-1">
                                <span @class(['block truncate text-[0.95rem] text-slate-900', 'font-bold' => $n, 'font-medium' => ! $n])>{{ $title }}</span>
                                <span @class(['flex gap-1 text-[0.8rem]', 'font-semibold text-slate-900' => $n, 'text-slate-500' => ! $n])>
                                    <span class="truncate">{{ $preview }}</span>
                                    @if($last)<span class="shrink-0">· {{ $last->created_at->timezone('Asia/Dhaka')->isToday() ? $last->created_at->timezone('Asia/Dhaka')->format('g:i a') : $last->created_at->timezone('Asia/Dhaka')->format('j M') }}</span>@endif
                                </span>
                            </span>
                            @if($n)<span class="grid min-w-5 place-items-center rounded-full bg-sky-600 px-1.5 text-[0.68rem] font-bold text-white">{{ $n }}</span>@endif
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-slate-500">No chats yet. Start one with the pencil button.</li>
                @endforelse
            </ul>
        </aside>

        {{-- Chat --}}
        <section @class(['min-w-0 flex-1 flex-col', 'flex' => $channel, 'hidden md:flex' => ! $channel])>
            @if($channel)
                @php($title = $channel->isDirect() ? $channel->titleFor($me) : $channel->name)
                <header class="flex items-center gap-3 border-b border-slate-200 px-3 py-2.5 shadow-[0_1px_2px_rgb(15_23_42/0.04)]">
                    <a href="{{ route('admin.messages.index') }}" class="grid size-9 place-items-center rounded-full text-sky-600 hover:bg-slate-100 md:hidden" aria-label="Back to chats">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                    @if($channel->isDirect())
                        <x-avatar :name="$title" size="size-10" class="rounded-full text-xs" />
                    @else
                        <span class="grid size-10 place-items-center rounded-full bg-gradient-to-br from-sky-500 to-violet-500 font-bold text-white">#</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-900">{{ $title }}</p>
                        <p class="truncate text-xs text-slate-500">
                            @if($channel->isDirect()) Direct message
                            @elseif($channel->audience === 'members') {{ $channel->members->count() }} members · {{ $channel->members->take(4)->pluck('name')->implode(', ') }}
                            @elseif($channel->audience === 'all') Everyone on the team
                            @else {{ config('users.roles.'.$channel->audience_role.'.label') ?? 'Group' }} @endif
                        </p>
                    </div>
                    @unless($channel->isDirect())
                        <button type="button" data-open="chat-info" class="grid size-9 place-items-center rounded-full text-sky-600 hover:bg-slate-100" aria-label="Conversation info">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                        </button>
                    @endunless
                </header>

                <div id="chat" class="flex min-h-0 flex-1 flex-col" data-me="{{ $me->id }}" data-group="{{ $channel->isDirect() ? 0 : 1 }}"
                     data-poll="{{ route('admin.messages.poll', $channel) }}" data-send="{{ route('admin.messages.store', $channel) }}"
                     data-edit="{{ route('admin.messages.update', ['message' => 0]) }}" data-delete="{{ route('admin.messages.destroy', ['message' => 0]) }}">
                    <div id="chat-log" class="flex-1 overflow-y-auto px-3 py-4 sm:px-6" aria-live="polite">
                        <p class="py-10 text-center text-sm text-slate-400">Loading…</p>
                    </div>
                    <form id="chat-form" method="POST" action="{{ route('admin.messages.store', $channel) }}" enctype="multipart/form-data" class="border-t border-slate-100 px-3 py-2.5">
                        @csrf
                        <div data-file-chip class="mb-2 hidden items-center gap-2 rounded-xl bg-slate-100 px-3 py-2 text-xs text-slate-700"><span data-file-name class="truncate"></span><button type="button" data-file-clear class="ml-auto font-semibold text-slate-500 hover:text-slate-900">Remove</button></div>
                        <div class="flex items-end gap-2">
                            <label class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-sky-600 hover:bg-slate-100" title="Attach a file">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"/></svg>
                                <input type="file" name="file" class="sr-only" data-file-input aria-label="Attach a file">
                            </label>
                            <textarea name="body" data-mentions="{{ json_encode($mentionOptions) }}" rows="1" maxlength="4000" placeholder="Aa" aria-label="Message"
                                      class="max-h-40 min-h-10 min-w-0 flex-1 resize-none rounded-3xl bg-slate-100 px-4 py-2.5 text-[0.95rem] outline-none focus:ring-2 focus:ring-slate-200" data-autogrow></textarea>
                            <button class="grid size-9 shrink-0 place-items-center rounded-full text-sky-600 hover:bg-slate-100" aria-label="Send">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="grid flex-1 place-items-center p-10 text-center">
                    <div>
                        <span class="mx-auto grid size-16 place-items-center rounded-full bg-sky-50 text-sky-600"><svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12Z"/></svg></span>
                        <p class="mt-4 font-semibold text-slate-900">Your messages</p>
                        <p class="mt-1 text-sm text-slate-500">Pick a chat, or send a message to a person or a group.</p>
                        <button type="button" data-open="new-chat" class="mt-4 rounded-full bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">New message</button>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- New chat: one person (direct) or several (group) --}}
    <dialog id="new-chat" class="m-auto w-[min(28rem,92vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/40">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
            <h2 class="font-semibold text-slate-900">New message</h2>
            <button type="button" data-close class="grid size-8 place-items-center rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Close">✕</button>
        </div>
        <div class="p-5">
            <input type="search" data-people-search placeholder="Search people" class="w-full rounded-full bg-slate-100 px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-slate-200">
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Message one person</p>
            <ul class="mt-1 max-h-56 overflow-y-auto" role="list">
                @foreach($others as $p)
                    <li data-person data-name="{{ Str::lower($p->name) }}">
                        <form method="POST" action="{{ route('admin.messages.dm', $p) }}">@csrf
                            <button class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left hover:bg-slate-100">
                                <x-avatar :name="$p->name" size="size-9" class="rounded-full text-[0.65rem]" />
                                <span><span class="block text-sm font-medium text-slate-900">{{ $p->name }}</span><span class="block text-xs text-slate-500">{{ $p->title ?: $p->roleLabel() }}</span></span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <details class="mt-4 rounded-xl border border-slate-200">
                <summary class="cursor-pointer list-none px-4 py-3 text-sm font-semibold text-slate-800">+ Create a group</summary>
                <form method="POST" action="{{ route('admin.messages.channels.store') }}" class="space-y-3 border-t border-slate-200 p-4">
                    @csrf
                    <input name="name" required maxlength="60" placeholder="Group name" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-slate-400" aria-label="Group name">
                    <div class="max-h-44 space-y-1 overflow-y-auto">
                        @foreach($others as $p)
                            <label class="flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50"><input type="checkbox" name="members[]" value="{{ $p->id }}" class="size-4 accent-sky-600"> {{ $p->name }}</label>
                        @endforeach
                    </div>
                    <button class="w-full rounded-full bg-sky-600 py-2 text-sm font-semibold text-white hover:bg-sky-700">Create group</button>
                </form>
            </details>
        </div>
    </dialog>

    @if($channel && ! $channel->isDirect())
        <dialog id="chat-info" class="m-auto w-[min(26rem,92vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/40">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <h2 class="font-semibold text-slate-900"># {{ $channel->name }}</h2>
                <button type="button" data-close class="grid size-8 place-items-center rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Close">✕</button>
            </div>
            <div class="p-5">
                @if($channel->description)<p class="mb-4 text-sm text-slate-600">{{ $channel->description }}</p>@endif
                @if($channel->audience !== 'members')
                    <p class="text-sm text-slate-600">{{ $channel->audience === 'all' ? 'Everyone with messaging access can read and write here.' : 'Open to everyone with the '.(config('users.roles.'.$channel->audience_role.'.label') ?? 'selected').' role.' }}</p>
                @else
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $channel->members->count() }} members</p>
                    <ul class="mt-2 space-y-1" role="list">
                        @foreach($channel->members as $member)
                            <li class="flex items-center gap-3 py-1 text-sm"><x-avatar :name="$member->name" size="size-8" class="rounded-full text-[0.6rem]" /> {{ $member->name }}</li>
                        @endforeach
                    </ul>
                    @if($others->reject(fn ($p) => $channel->members->contains($p))->isNotEmpty())
                        <form method="POST" action="{{ route('admin.messages.members.store', $channel) }}" class="mt-4 flex gap-2">
                            @csrf
                            <select name="members[]" required class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm" aria-label="Add a person">
                                @foreach($others->reject(fn ($p) => $channel->members->contains($p)) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                            </select>
                            <button class="rounded-full bg-sky-600 px-4 text-sm font-semibold text-white">Add</button>
                        </form>
                    @endif
                @endif
            </div>
        </dialog>
    @endif
</x-admin::layout>
