{{-- Messenger: chat list | chat. Behaviour is in resources/js/chat.js (no inline handlers: strict CSP). --}}
<x-admin::layout :title="$channel ? $channel->titleFor(auth()->user()) : 'Messages'">
    @php
        $me = auth()->user();
        $direct = $channel?->isDirect();
        $other = $direct ? $channel->otherUser($me) : null;
        $title = $channel?->titleFor($me);
        $pinnedChat = $channel && isset($pins[$channel->id]);
        $canManage = $channel && $me->can('manage', $channel);
        $canAdd = $channel && $me->can('addMembers', $channel);
        $outside = $canAdd ? $people->reject(fn ($p) => $channel->members->contains('id', $p->id))->values() : collect();
        $iconBtn = 'grid size-11 shrink-0 place-items-center rounded-full text-sky-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-sky-700';
        $field = 'w-full rounded-xl border border-slate-400 bg-white px-3 py-2.5 text-base text-slate-900 outline-none focus:border-sky-700 focus:ring-2 focus:ring-sky-200 md:text-sm';
        $primary = 'min-h-11 rounded-full bg-sky-700 px-5 text-sm font-semibold text-white hover:bg-sky-800';
        $danger = 'min-h-11 w-full rounded-full border border-red-300 px-5 text-sm font-semibold text-red-700 hover:bg-red-50';
        $dialog = 'm-auto max-h-[calc(100dvh-2rem)] w-[min(28rem,92vw)] overflow-y-auto rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/50';
    @endphp

    {{-- The margins cancel the page padding, so this fills the screen exactly (above the phone menu). --}}
    <div class="-mx-4 -mt-8 -mb-36 flex h-[calc(100dvh-7.5rem-env(safe-area-inset-bottom))] overflow-hidden bg-white sm:-mx-6 lg:-mx-10 lg:-mt-10 lg:-mb-28 lg:h-dvh" data-messenger>

        <aside @class(['w-full shrink-0 flex-col border-r border-slate-200 md:flex md:w-80', 'hidden' => $channel, 'flex' => ! $channel]) aria-label="Chats">
            <div class="flex items-center justify-between px-4 pt-4 pb-2">
                <h1 class="text-xl font-bold text-slate-900">Chats</h1>
                <button type="button" data-open="new-chat" class="{{ $iconBtn }} bg-slate-100" title="New message or group" aria-label="New message or group">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </button>
            </div>
            <div class="px-4 pb-2">
                <label class="relative block"><span class="sr-only">Search chats and people</span>
                    <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" data-chat-search placeholder="Search chats and people" class="min-h-11 w-full rounded-full bg-slate-100 pr-3 pl-9 text-base text-slate-900 outline-none placeholder:text-slate-600 focus:ring-2 focus:ring-sky-700 md:text-sm">
                </label>
                <div class="mt-2 flex gap-1 text-xs font-semibold" role="group" aria-label="Show">
                    @foreach(['all' => 'All', 'unread' => 'Unread', 'groups' => 'Groups', 'people' => 'People'] as $k => $label)
                        <button type="button" data-chat-tab="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}" class="min-h-11 rounded-full px-3 text-slate-700 hover:bg-slate-100 aria-pressed:bg-sky-50 aria-pressed:text-sky-800 lg:min-h-8">{{ $label }}</button>
                    @endforeach
                </div>
            </div>
            <ul role="list" class="flex-1 overflow-y-auto overscroll-contain px-2 pb-4" data-chat-list data-url="{{ route('admin.messages.list', array_filter(['active' => $channel?->id])) }}">
                @include('workspace::messages._list', ['activeId' => $channel?->id])
            </ul>
        </aside>

        <section @class(['min-w-0 flex-1 flex-col', 'flex' => $channel, 'hidden md:flex' => ! $channel]) @if($channel) aria-label="Chat with {{ $title }}" @endif>
            @if($channel)
                <header class="flex items-center gap-2 border-b border-slate-200 px-2 py-2 sm:px-3">
                    <a href="{{ route('admin.messages.index') }}" class="{{ $iconBtn }} md:hidden" aria-label="Back to chats">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                    @if($direct)
                        <x-staff-avatar :user="$other" :name="$title" size="md" />
                    @else
                        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-sky-700 to-violet-700 font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($title, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-900">{{ $title }}</p>
                        <p class="truncate text-xs text-slate-600" data-presence>
                            @if($direct) {{ $other?->presenceLabel() ?? 'Direct message' }}
                            @elseif($channel->audience === 'members') {{ $channel->members->count() }} {{ \Illuminate\Support\Str::plural('member', $channel->members->count()) }}
                            @elseif($channel->audience === 'all') Everyone on the team
                            @else {{ config('users.roles.'.$channel->audience_role.'.label') ?? 'Group' }} @endif
                        </p>
                    </div>
                    <button type="button" data-open="chat-info" class="{{ $iconBtn }}" aria-label="{{ $direct ? 'Chat details' : 'Group details and settings' }}" title="{{ $direct ? 'Chat details' : 'Group settings' }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                    </button>
                </header>

                @include('workspace::messages._chat', ['group' => ! $direct])
            @else
                <div class="grid flex-1 place-items-center p-10 text-center">
                    <div>
                        <span class="mx-auto grid size-16 place-items-center rounded-full bg-sky-50 text-sky-700"><svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12Z"/></svg></span>
                        <p class="mt-4 font-semibold text-slate-900">Your messages</p>
                        <p class="mt-1 text-sm text-slate-600">Pick a person or a group to start.</p>
                        <button type="button" data-open="new-chat" class="{{ $primary }} mt-4">New message</button>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- New message or group --}}
    <dialog id="new-chat" class="{{ $dialog }}" aria-labelledby="new-chat-title">
        <div class="flex items-center justify-between border-b border-slate-200 py-2 pr-2 pl-5">
            <h2 id="new-chat-title" class="font-semibold text-slate-900">New message</h2>
            <button type="button" data-close class="{{ $iconBtn }} text-slate-700" aria-label="Close">✕</button>
        </div>
        <div class="p-5">
            <input type="search" data-people-search placeholder="Search people" aria-label="Search people" class="{{ $field }}">
            <ul class="mt-2 max-h-56 overflow-y-auto" role="list">
                @foreach($people as $p)
                    <li data-person data-name="{{ \Illuminate\Support\Str::lower($p->name) }}">
                        <form method="POST" action="{{ route('admin.messages.dm', $p) }}">@csrf
                            <button class="flex min-h-12 w-full items-center gap-3 rounded-xl px-2 py-1.5 text-left hover:bg-slate-100">
                                <x-staff-avatar :user="$p" size="md" />
                                <span class="min-w-0"><span class="block truncate text-sm font-medium text-slate-900">{{ $p->name }}</span><span class="block truncate text-xs text-slate-600">{{ $p->title ?: $p->roleLabel() }}</span></span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <details class="mt-4 rounded-xl border border-slate-300">
                <summary class="flex min-h-11 cursor-pointer list-none items-center px-4 text-sm font-semibold text-slate-900">+ Create a group</summary>
                <form method="POST" action="{{ route('admin.messages.channels.store') }}" class="space-y-3 border-t border-slate-200 p-4">
                    @csrf
                    <input name="name" required maxlength="60" placeholder="Group name" aria-label="Group name" class="{{ $field }}">
                    <div class="max-h-44 overflow-y-auto">
                        @foreach($people as $p)
                            <label class="flex min-h-11 items-center gap-3 rounded-lg px-2 text-sm hover:bg-slate-50"><input type="checkbox" name="members[]" value="{{ $p->id }}" class="size-5 accent-sky-700"> {{ $p->name }}</label>
                        @endforeach
                    </div>
                    <button class="{{ $primary }} w-full">Create group</button>
                </form>
            </details>
        </div>
    </dialog>

    @if($channel)
        {{-- Details and settings --}}
        <dialog id="chat-info" class="{{ $dialog }}" aria-labelledby="chat-info-title">
            <div class="flex items-center justify-between border-b border-slate-200 py-2 pr-2 pl-5">
                <h2 id="chat-info-title" class="truncate font-semibold text-slate-900">{{ $title }}</h2>
                <button type="button" data-close class="{{ $iconBtn }} text-slate-700" aria-label="Close">✕</button>
            </div>
            <div class="space-y-5 p-5">
                @if($direct)
                    <div class="text-center">
                        <x-staff-avatar :user="$other" :name="$title" size="2xl" class="mx-auto" />
                        <p class="mt-3 font-semibold text-slate-900">{{ $title }}</p>
                        <p class="text-sm text-slate-600">{{ $other?->title ?: $other?->roleLabel() }}</p>
                    </div>
                @elseif($channel->description && ! $canManage)
                    <p class="text-sm text-slate-700">{{ $channel->description }}</p>
                @endif

                <form method="POST" action="{{ route('admin.messages.channels.pin', $channel) }}">@csrf
                    <button class="min-h-11 w-full rounded-full border border-slate-300 px-5 text-sm font-semibold text-slate-900 hover:bg-slate-50">{{ $pinnedChat ? 'Unpin this chat' : 'Pin this chat to the top' }}</button>
                </form>

                @if($canManage)
                    <form method="POST" action="{{ route('admin.messages.channels.update', $channel) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <label class="block text-sm font-medium text-slate-800">Group name <input name="name" required maxlength="60" value="{{ $channel->name }}" class="{{ $field }} mt-1"></label>
                        <label class="block text-sm font-medium text-slate-800">What is it for? <input name="description" maxlength="200" value="{{ $channel->description }}" class="{{ $field }} mt-1"></label>
                        <button class="{{ $primary }}">Save name</button>
                        @if($channel->space)<p class="text-xs text-slate-600">This also renames the space. Its members and task board stay together.</p>@endif
                    </form>
                @endif

                @unless($direct)
                    @if($channel->audience !== 'members')
                        <p class="text-sm text-slate-700">{{ $channel->audience === 'all' ? 'Everyone with messaging access can read and write here.' : 'Open to everyone with the '.(config('users.roles.'.$channel->audience_role.'.label') ?? 'selected').' role.' }}</p>
                    @else
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Members ({{ $channel->members->count() }})</p>
                            <ul class="mt-2" role="list">
                                @foreach($channel->members->sortBy('name') as $member)
                                    <li class="flex min-h-12 items-center gap-3 text-sm">
                                        <x-staff-avatar :user="$member" size="md" />
                                        <span class="min-w-0 flex-1 truncate text-slate-900">{{ $member->name }}@if($member->is($me)) (you)@endif</span>
                                        @if($canManage && ! $member->is($me) && $channel->members->count() > 1)
                                            <form method="POST" action="{{ route('admin.messages.members.destroy', [$channel, $member]) }}" data-confirm="Remove {{ $member->name }} from {{ $channel->name }}?">
                                                @csrf @method('DELETE')
                                                <button class="min-h-11 rounded-full px-3 text-sm font-semibold text-red-700 hover:bg-red-50" aria-label="Remove {{ $member->name }}">Remove</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @if($outside->isNotEmpty())
                                <form method="POST" action="{{ route('admin.messages.members.store', $channel) }}" class="mt-3 border-t border-slate-200 pt-3">
                                    @csrf
                                    <p class="text-sm font-semibold text-slate-900">Add people</p>
                                    <div class="mt-1 max-h-40 overflow-y-auto">
                                        @foreach($outside as $p)
                                            <label class="flex min-h-11 items-center gap-3 rounded-lg px-1 text-sm hover:bg-slate-50"><input type="checkbox" name="members[]" value="{{ $p->id }}" class="size-5 accent-sky-700"> {{ $p->name }}</label>
                                        @endforeach
                                    </div>
                                    <button class="{{ $primary }} mt-2">Add to group</button>
                                </form>
                            @endif
                        </div>
                        @can('leave', $channel)
                            @if($channel->members->count() > 1)
                                <form method="POST" action="{{ route('admin.messages.members.destroy', [$channel, $me]) }}" data-confirm="Leave {{ $channel->name }}? You won't see its messages any more.">
                                    @csrf @method('DELETE')
                                    <button class="{{ $danger }}">Leave group</button>
                                </form>
                            @endif
                        @endcan
                        @can('delete', $channel)
                            <form method="POST" action="{{ route('admin.messages.channels.destroy', $channel) }}" data-confirm="Delete the group {{ $channel->name }} for everyone?">
                                @csrf @method('DELETE')
                                <button class="{{ $danger }}">Delete group</button>
                            </form>
                        @endcan
                        @if($channel->space)
                            <a href="{{ route('admin.spaces.show', $channel->space) }}" class="flex min-h-11 items-center justify-center text-sm font-semibold text-sky-800 underline">Open the space</a>
                        @endif
                    @endif
                @endunless
            </div>
        </dialog>

        @include('workspace::messages._forward')
    @endif
</x-admin::layout>
