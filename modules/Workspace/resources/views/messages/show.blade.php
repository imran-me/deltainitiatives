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
    <div class="-mx-4 -mt-8 -mb-24 flex h-[calc(100dvh-7.5rem-env(safe-area-inset-bottom))] overflow-hidden bg-white sm:-mx-6 lg:-mx-10 lg:-mt-10 lg:-mb-28 lg:h-dvh" data-messenger>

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
                    <input type="search" data-chat-search placeholder="Search chats and people" class="min-h-11 w-full rounded-full bg-slate-100 pr-3 pl-9 text-base text-slate-900 outline-none placeholder:text-slate-600 focus:ring-2 focus:ring-sky-300 md:text-sm">
                </label>
                <div class="mt-2 flex gap-1 text-xs font-semibold" role="group" aria-label="Show">
                    @foreach(['all' => 'All', 'unread' => 'Unread', 'groups' => 'Groups', 'people' => 'People'] as $k => $label)
                        <button type="button" data-chat-tab="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}" class="min-h-11 rounded-full px-3 text-slate-700 hover:bg-slate-100 aria-pressed:bg-sky-50 aria-pressed:text-sky-800 md:min-h-8">{{ $label }}</button>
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
                        <x-avatar :name="$title" :src="$other?->photoUrl()" size="size-10" class="shrink-0 !rounded-full text-xs" />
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

                <div id="chat" class="relative flex min-h-0 flex-1 flex-col" data-me="{{ $me->id }}" data-group="{{ $direct ? 0 : 1 }}"
                     data-poll="{{ route('admin.messages.poll', $channel) }}" data-send="{{ route('admin.messages.store', $channel) }}"
                     data-message="{{ url('/admin/messages/m') }}" data-max-kb="{{ config('workspace.attachment_max_kb') }}"
                     data-reactions="{{ json_encode(\Modules\Workspace\Models\Message::REACTIONS) }}">

                    {{-- Pinned messages: newest first; opens to show them all --}}
                    <details data-pins hidden class="group/pins border-b border-slate-200 bg-slate-50 text-sm">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 text-slate-800 [&::-webkit-details-marker]:hidden">
                            <svg class="size-4 shrink-0 text-sky-700" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16 3v2l-1 1v5l3 3v2h-5v5l-1 1-1-1v-5H6v-2l3-3V6L8 5V3z"/></svg>
                            <span class="min-w-0 flex-1 truncate" data-pins-label></span>
                            <svg class="size-4 shrink-0 text-slate-500 transition group-open/pins:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <ul role="list" data-pins-list class="max-h-48 overflow-y-auto px-2 pb-2"></ul>
                    </details>

                    <div id="chat-log" class="flex-1 overflow-y-auto overscroll-contain px-3 py-4 sm:px-6" role="log" aria-label="Messages" tabindex="0">
                        <p class="py-10 text-center text-sm text-slate-600">Loading…</p>
                    </div>
                    <button type="button" data-jump-latest hidden class="absolute right-4 bottom-20 z-10 min-h-10 rounded-full bg-white px-4 text-sm font-semibold text-sky-800 shadow-lg ring-1 ring-slate-300">New messages ↓</button>

                    <form id="chat-form" method="POST" action="{{ route('admin.messages.store', $channel) }}" enctype="multipart/form-data" class="border-t border-slate-200 px-2 py-2 sm:px-3">
                        @csrf
                        <input type="hidden" name="reply_to_id" value="" data-reply-id>
                        <div data-compose-bar hidden class="mb-2 flex items-center gap-2 rounded-xl border-l-4 border-sky-700 bg-slate-100 py-1 pl-3 text-xs text-slate-700">
                            <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900" data-compose-title></span><span class="block truncate" data-compose-text></span></span>
                            <button type="button" data-compose-cancel class="{{ $iconBtn }} text-slate-700" aria-label="Cancel">✕</button>
                        </div>
                        <div data-file-chip hidden class="mb-2 flex items-center gap-3 rounded-xl bg-slate-100 p-2 text-xs text-slate-800">
                            <img data-file-preview hidden alt="" class="size-16 shrink-0 rounded-lg object-cover">
                            <span data-file-name class="min-w-0 flex-1 truncate"></span>
                            <button type="button" data-file-clear class="{{ $iconBtn }} text-slate-700" aria-label="Remove the file">✕</button>
                        </div>
                        <div class="flex items-end gap-1">
                            <label class="{{ $iconBtn }} cursor-pointer focus-within:outline-2 focus-within:outline-sky-700" title="Attach a photo or file">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m21 11-8.5 8.5a5 5 0 0 1-7-7L14 4a3.5 3.5 0 0 1 5 5l-8.5 8.5a2 2 0 0 1-3-3L15 7"/></svg>
                                <input type="file" name="file" class="sr-only" data-file-input aria-label="Attach a photo or file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.png,.jpg,.jpeg,.webp,.zip">
                            </label>
                            <textarea name="body" data-mentions="{{ json_encode($mentionOptions) }}" rows="1" maxlength="4000" placeholder="Write or paste an image" aria-label="Message"
                                      class="max-h-40 min-h-11 min-w-0 flex-1 resize-none rounded-3xl bg-slate-100 px-4 py-2.5 text-base text-slate-900 outline-none placeholder:text-slate-600 focus:ring-2 focus:ring-sky-300 md:text-[0.95rem]"></textarea>
                            <button data-send-button class="{{ $iconBtn }} disabled:opacity-50" aria-label="Send">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg>
                            </button>
                        </div>
                    </form>
                    <div data-drop hidden class="pointer-events-none absolute inset-2 z-20 grid place-items-center rounded-2xl border-2 border-dashed border-sky-700 bg-sky-50/95 text-sm font-semibold text-sky-900">Drop the file to attach it</div>
                </div>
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
                                <x-avatar :name="$p->name" :src="$p->photoUrl()" size="size-9" class="shrink-0 !rounded-full text-[0.65rem]" />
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
                        <x-avatar :name="$title" :src="$other?->photoUrl()" size="size-24" class="mx-auto !rounded-full text-2xl" />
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
                                        <x-avatar :name="$member->name" :src="$member->photoUrl()" size="size-9" class="shrink-0 !rounded-full text-[0.6rem]" />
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

        {{-- Forward --}}
        <dialog id="forward" class="{{ $dialog }}" aria-labelledby="forward-title">
            <form data-forward-form>
                <div class="flex items-center justify-between border-b border-slate-200 py-2 pr-2 pl-5">
                    <h2 id="forward-title" class="font-semibold text-slate-900">Forward to</h2>
                    <button type="button" data-close class="{{ $iconBtn }} text-slate-700" aria-label="Close">✕</button>
                </div>
                <div class="max-h-[50dvh] overflow-y-auto p-3">
                    @php($directIds = $conversations->filter->isDirect()->map(fn ($c) => $c->otherUser($me)?->id)->filter()->all())
                    @foreach($conversations as $c)
                        <label class="flex min-h-12 items-center gap-3 rounded-lg px-2 text-sm hover:bg-slate-50"><input type="checkbox" name="channels" value="{{ $c->id }}" class="size-5 accent-sky-700"> <span class="truncate">{{ $c->titleFor($me) }}</span></label>
                    @endforeach
                    @foreach($people->reject(fn ($p) => in_array($p->id, $directIds, true)) as $p)
                        <label class="flex min-h-12 items-center gap-3 rounded-lg px-2 text-sm hover:bg-slate-50"><input type="checkbox" name="users" value="{{ $p->id }}" class="size-5 accent-sky-700"> <span class="truncate">{{ $p->name }}</span></label>
                    @endforeach
                </div>
                <div class="border-t border-slate-200 p-4"><button class="{{ $primary }} w-full disabled:opacity-50">Forward</button></div>
            </form>
        </dialog>
    @endif
</x-admin::layout>
