{{-- Chat list rows: pinned chats, recent chats, then everyone else on the team. Also served on its own by messages.list. --}}
@php
    $me = auth()->user();
    $withChat = $conversations->filter->isDirect()->map(fn ($c) => $c->otherUser($me)?->id)->filter()->all();
    $rest = $people->reject(fn ($p) => in_array($p->id, $withChat, true))->values();
@endphp
@foreach($conversations as $c)
    @php
        $last = $lastMessages[$c->id] ?? null;
        $other = $c->isDirect() ? $c->otherUser($me) : null;
        $title = $c->titleFor($me);
        $n = $unread[$c->id] ?? 0;
        $who = ! $last ? '' : ($last->user_id === $me->id ? 'You: ' : ($c->isDirect() ? '' : \Illuminate\Support\Str::before(preg_replace('/^md\.?\s+/i', '', (string) $last->user?->name), ' ').': '));
        $preview = $last ? $who.$last->snippet(60) : ($c->isDirect() ? 'Say hello 👋' : 'No messages yet');
        $at = $last?->created_at->timezone('Asia/Dhaka');
        $active = ($activeId ?? null) === $c->id;
    @endphp
    <li data-chat-item data-kind="{{ $c->isDirect() ? 'people' : 'groups' }}" data-unread="{{ $n }}" data-name="{{ \Illuminate\Support\Str::lower($title) }}">
        <a href="{{ route('admin.messages.show', $c) }}" @class(['flex min-h-16 items-center gap-3 rounded-xl px-2.5 py-2 hover:bg-slate-100', 'bg-sky-50 hover:bg-sky-50' => $active]) @if($active) aria-current="page" @endif>
            <span class="relative shrink-0">
                @if($c->isDirect())
                    <x-avatar :name="$title" :src="$other?->photoUrl()" size="size-12" class="!rounded-full text-sm" />
                    @if($other?->isOnline())<span class="absolute right-0 bottom-0 size-3.5 rounded-full bg-emerald-500 ring-2 ring-white"><span class="sr-only">Active now</span></span>@endif
                @else
                    <span class="grid size-12 place-items-center rounded-full bg-gradient-to-br from-sky-700 to-violet-700 text-lg font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($title, 0, 1)) }}</span>
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-1.5">
                    <span @class(['truncate text-[0.95rem] text-slate-900', 'font-bold' => $n, 'font-medium' => ! $n])>{{ $title }}</span>
                    @isset($pins[$c->id])<svg class="size-3.5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="Pinned"><path d="M16 3v2l-1 1v5l3 3v2h-5v5l-1 1-1-1v-5H6v-2l3-3V6L8 5V3z"/></svg>@endisset
                </span>
                <span @class(['flex gap-1 text-[0.8rem]', 'font-semibold text-slate-900' => $n, 'text-slate-600' => ! $n])>
                    <span class="truncate">{{ $preview }}</span>
                    @if($at)<span class="shrink-0">· {{ $at->isToday() ? $at->format('g:i a') : $at->format('j M') }}</span>@endif
                </span>
            </span>
            @if($n)<span class="grid min-w-5 place-items-center rounded-full bg-sky-700 px-1.5 text-[0.7rem] leading-5 font-bold text-white">{{ $n > 99 ? '99+' : $n }}<span class="sr-only"> unread</span></span>@endif
        </a>
    </li>
@endforeach

@if($rest->isNotEmpty())
    <li data-chat-heading class="px-2.5 pt-4 pb-1 text-xs font-semibold text-slate-600">More people</li>
    @foreach($rest as $p)
        <li data-chat-item data-kind="people" data-unread="0" data-more data-name="{{ \Illuminate\Support\Str::lower($p->name) }}">
            <form method="POST" action="{{ route('admin.messages.dm', $p) }}">@csrf
                <button class="flex min-h-16 w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-slate-100">
                    <span class="relative shrink-0">
                        <x-avatar :name="$p->name" :src="$p->photoUrl()" size="size-12" class="!rounded-full text-sm" />
                        @if($p->isOnline())<span class="absolute right-0 bottom-0 size-3.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>@endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[0.95rem] font-medium text-slate-900">{{ $p->name }}</span>
                        <span class="block truncate text-[0.8rem] text-slate-600">{{ $p->isOnline() ? 'Active now' : ($p->title ?: $p->roleLabel()) }}</span>
                    </span>
                </button>
            </form>
        </li>
    @endforeach
@endif
<li data-chat-empty hidden class="px-4 py-10 text-center text-sm text-slate-600">Nothing here.</li>
