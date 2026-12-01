<x-admin::layout :title="$space->name">
@php
    $me = auth()->user();
    $board = $space->board;
    $cols = $board?->columns ?? collect();
    $rows = $cols->flatMap(fn ($c) => $c->tasks->map(fn ($t) => ['task' => $t, 'column' => $c]));
    $palette = ['#64748b', '#2563eb', '#eab308', '#0d9488', '#16a34a', '#7c3aed'];
    $colHex = $cols->values()->mapWithKeys(fn ($c, $i) => [$c->id => $c->is_done ? '#16a34a' : $palette[$i % count($palette)]]);
@endphp

<div class="mb-3 flex items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2.5 sm:mb-5 sm:flex-wrap sm:gap-4 sm:p-4 shadow-sm" style="border-left: 6px solid {{ $space->hex() }}">
    <a href="{{ route('admin.spaces.index') }}" class="grid size-11 shrink-0 place-items-center rounded-full text-slate-600 hover:bg-slate-100" aria-label="All spaces"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></a>
    <span class="grid size-10 shrink-0 place-items-center rounded-xl text-lg font-bold text-white sm:size-12 sm:text-xl" style="background: {{ $space->hex() }}">{{ mb_strtoupper(mb_substr($space->name, 0, 1)) }}</span>
    <div class="min-w-0 flex-1">
        <h1 class="line-clamp-2 text-base leading-tight font-bold wrap-anywhere text-slate-900 sm:text-xl">{{ $space->name }}</h1>
        <p class="hidden text-sm text-slate-600 sm:block">{{ $space->description ?: 'Group chat, shared task board and members in one place.' }}</p>
    </div>
    <span class="max-sm:hidden"><x-staff-avatar-group :users="$space->members" label="Members" /></span>
    @if($board)<a href="{{ route('admin.boards.show', $board) }}" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"><span class="max-sm:hidden">Open task&nbsp;</span><span class="capitalize">board</span></a>@endif
</div>

<div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_24rem]">
    {{-- Group chat --}}
    <section class="flex h-[calc(100dvh-15.75rem-env(safe-area-inset-bottom))] min-h-72 sm:h-[calc(100dvh-17.5rem-env(safe-area-inset-bottom))] flex-col lg:h-[calc(100dvh-14rem)] lg:min-h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Group chat">
        <header class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="font-semibold text-slate-900"># {{ $space->name }} <span class="font-normal text-slate-600 max-sm:hidden">· group chat</span></p>
            @if($space->channel)<a href="{{ route('admin.messages.show', $space->channel) }}" class="text-xs font-semibold text-sky-700 hover:underline">Open in Messages</a>@endif
        </header>
        @if($space->channel)
            @include('workspace::messages._chat', ['channel' => $space->channel, 'group' => true])
        @endif
    </section>

    <div class="space-y-5">
        {{-- Board status at a glance --}}
        @if($board)
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="font-semibold text-slate-900">Task board</h2><a href="{{ route('admin.boards.show', $board) }}" class="text-xs font-semibold text-sky-700 hover:underline">Open →</a></div>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach($cols as $c)
                        <a href="{{ route('admin.boards.show', $board) }}" class="rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-slate-100 hover:ring-slate-300"><span class="block text-2xl font-bold" style="color: {{ $colHex[$c->id] }}">{{ $c->tasks->count() }}</span><span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $c->name }}</span></a>
                    @endforeach
                </div>
            </section>

            {{-- Who is doing what --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="font-semibold text-slate-900">Who is doing what</h2>
                <ul class="mt-3 space-y-3" role="list">
                    @foreach($space->members as $m)
                        @php $mine = $rows->filter(fn ($r) => $r['task']->assignees->contains('id', $m->id) && ! $r['column']->is_done)->values(); @endphp
                        <li>
                            <div class="flex items-center gap-2">
                                <x-staff-avatar :user="$m" size="sm" presence />
                                <span class="flex-1 truncate text-sm font-semibold text-slate-800">{{ $m->name }}@if($m->pivot->is_lead) <span class="ml-1 rounded bg-amber-50 px-1.5 text-[10px] font-semibold text-amber-700">Lead</span>@endif</span>
                                <span class="text-xs text-slate-500">{{ $mine->count() }} open</span>
                            </div>
                            @if($mine->isNotEmpty())
                                <ul class="ml-10 mt-1.5 space-y-1" role="list">
                                    @foreach($mine->take(4) as $r)
                                        <li><a href="{{ route('admin.boards.show', [$board, 'task' => $r['task']->id]) }}" class="flex items-center gap-2 rounded-lg px-2 py-1 text-xs hover:bg-slate-50">
                                            <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold text-white" style="background: {{ $colHex[$r['column']->id] }}">{{ $r['column']->name }}</span>
                                            <span class="truncate text-slate-700">{{ $r['task']->title }}</span>
                                            @if($r['task']->isOverdue())<span class="ml-auto shrink-0 font-semibold text-red-600">late</span>@endif
                                        </a></li>
                                    @endforeach
                                    @if($mine->count() > 4)<li class="px-2 text-[11px] text-slate-400">+{{ $mine->count() - 4 }} more</li>@endif
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Members --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="font-semibold text-slate-900">Members <span class="font-normal text-slate-400">{{ $space->members->count() }}</span></h2>
            <ul class="mt-3 space-y-1.5" role="list">
                @foreach($space->members as $m)
                    <li class="flex items-center gap-2 text-sm">
                        <span class="flex-1 truncate text-slate-800">{{ $m->name }} <span class="text-xs text-slate-400">{{ $m->title ?: $m->roleLabel() }}</span></span>
                        @if($canManage && $space->members->count() > 1)
                            <form method="POST" action="{{ route('admin.spaces.members.destroy', [$space, $m]) }}" data-confirm="Remove {{ $m->name }} from {{ $space->name }}? They lose the chat and the board.">@csrf @method('DELETE')<button class="text-xs text-red-600 hover:underline">Remove</button></form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if($canManage && $candidates->isNotEmpty())
                <form method="POST" action="{{ route('admin.spaces.members.store', $space) }}" class="mt-4 flex gap-2">@csrf
                    <select name="user_id" class="field-control mt-0 min-w-0 flex-1 py-1.5 text-sm" aria-label="Add a member">@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    <x-button variant="dark" size="xs">Add</x-button>
                </form>
                <p class="mt-1 text-xs text-slate-500">Adding someone gives them this chat and this board.</p>
            @endif
        </section>
    </div>
</div>

@if($space->channel)
    @include('workspace::messages._forward')
@endif
</x-admin::layout>
