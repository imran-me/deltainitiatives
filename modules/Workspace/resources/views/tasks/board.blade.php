<x-admin::layout :title="$board->name">
@php
    /* Ported from EON ERP (task-module/task/show + partials/board-card): column accent on the
       card's left rail, lifted card shadow, footer sweep, two-line title, chip row, footer
       with people / sub-task ring / comments / ‹ ›. Column accent resolved from the NAME. */
    $kbcPalette = ['blue' => '#2563eb', 'yellow' => '#eab308', 'green' => '#16a34a', 'red' => '#dc2626', 'purple' => '#7c3aed', 'gray' => '#64748b', 'teal' => '#0d9488', 'pink' => '#db2777'];
    $kbcAccent = function ($col, $i) use ($kbcPalette) {
        $name = preg_replace('/[^a-z]/', '', strtolower($col->name ?? ''));
        if (\Illuminate\Support\Str::contains($name, ['cancel', 'reject', 'dropped'])) return $kbcPalette['red'];
        if ($col->is_done || \Illuminate\Support\Str::contains($name, ['done', 'complete', 'finish', 'closed'])) return $kbcPalette['green'];
        if (\Illuminate\Support\Str::contains($name, ['progress', 'doing', 'ongoing', 'wip'])) return $kbcPalette['yellow'];
        if (\Illuminate\Support\Str::contains($name, ['todo', 'pending', 'backlog', 'queue'])) return $kbcPalette['blue'];
        if (\Illuminate\Support\Str::contains($name, ['note', 'idea'])) return $kbcPalette['purple'];
        if (\Illuminate\Support\Str::contains($name, ['review', 'check', 'approv'])) return $kbcPalette['teal'];
        return array_values($kbcPalette)[$i % count($kbcPalette)];
    };
    $kbcDeep = function (string $hex): string { [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x'); return sprintf('#%02x%02x%02x', (int) round($r * .9), (int) round($g * .9), (int) round($b * .9)); };
    $kbcSoft = function (string $hex): string { [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x'); return "rgba({$r}, {$g}, {$b}, .8)"; };
    $prio = [
        'urgent' => ['Urgent', 'text-red-600', 3],
        'high' => ['High', 'text-red-500', 3],
        'normal' => ['Medium', 'text-yellow-500', 2],
        'low' => ['Low', 'text-blue-500', 1],
    ];
    $memberJson = $board->members->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'initials' => initials($m->name)])->values();
@endphp

<style>
    .kbc-col { --tk-card-w: 283px; --tk-card-min-h: 112px; --tk-pad: 10px; width: calc(var(--tk-card-w) + 44px); }
    .kbc-col .task-list { scrollbar-gutter: stable; scrollbar-width: thin; scrollbar-color: #cbd5e0 #f7fafc; }
    .tk-card { width: var(--tk-card-w, 283px); min-height: var(--tk-card-min-h, 112px); padding: var(--tk-pad, 10px); display: flex; flex-direction: column; position: relative; }
    .kbc-col .tk-card { box-shadow: 0 6.3px 7px -2px rgba(17,21,45,.22), 0 1.8px 2.5px rgba(17,21,45,.105); transition: top .3s cubic-bezier(.22,.8,.28,1), box-shadow .3s cubic-bezier(.22,.8,.28,1), border-color .3s cubic-bezier(.22,.8,.28,1); top: 0; }
    .kbc-col .tk-card:hover { top: -3.5px; box-shadow: 0 14px 19px -12px rgba(17,21,45,.35), 0 3.5px 6px -3px rgba(17,21,45,.12); }
    .kbc-col .tk-card.tk-dragging, .kbc-col .tk-card.tk-dragging:hover { top: 0; }
    .kbc-col .task-item { border-left: 4px solid var(--kbc-deep, var(--kbc-strong)); }
    .kbc-col .task-item:hover { border-color: var(--kbc-soft, var(--kbc-strong)); border-left-color: var(--kbc-deep, var(--kbc-strong)); }
    .tk-title { flex: 0 1 auto; max-height: calc(2 * 1.375em); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .tk-meta { margin-top: auto; }
    .tk-foot { position: relative; border-top: 1px solid #f1f5f9; margin-top: 8px; padding-top: 4px; }
    .tk-foot::after { content: ''; position: absolute; top: -1px; left: 0; right: 0; height: 1px; background: var(--kbc-strong, #2563eb); transform: scaleX(0); transform-origin: left center; transition: transform .45s cubic-bezier(.22,.61,.36,1); }
    .task-item:hover .tk-foot::after { transform: scaleX(1); }
    .tk-ring-fill { transition: stroke-dashoffset .45s cubic-bezier(.22,.61,.36,1); }
    .tk-pop { position: fixed; z-index: 9999; }
    @media (prefers-reduced-motion: reduce) { .kbc-col .tk-card, .tk-foot::after, .tk-ring-fill { transition: none; } .kbc-col .tk-card:hover { top: 0; } }
</style>

<div class="flex h-full flex-col" id="board-root" data-field-url="{{ route('admin.tasks.field', ['task' => 0]) }}" data-dup-url="{{ route('admin.tasks.duplicate', ['task' => 0]) }}"
     data-delete-url="{{ route('admin.tasks.destroy', ['task' => 0]) }}" data-members='@json($memberJson)' data-labels='@json($boardLabels)'>

    {{-- Header: board switcher (EON) + search + quick filters --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.boards.index') }}" class="grid size-9 place-items-center rounded-md border border-gray-300 text-gray-500 hover:bg-gray-50" aria-label="All boards">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>
        <label class="text-sm font-semibold text-gray-700" for="board-switch">Board</label>
        <div class="relative">
            <select id="board-switch" data-board-switch class="h-[38px] appearance-none rounded-md border border-gray-300 bg-white pl-3 pr-8 text-sm font-medium text-gray-700 hover:bg-gray-50">
                @foreach($boards as $b)<option value="{{ route('admin.boards.show', $b) }}" @selected($b->id === $board->id)>{{ $b->name }}</option>@endforeach
            </select>
            <svg class="pointer-events-none absolute right-2.5 top-1/2 size-3 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 8l4 4 4-4"/></svg>
        </div>
        <div class="flex -space-x-2">
            @foreach($board->members->take(5) as $m)<span class="grid size-7 place-items-center rounded-full bg-indigo-500 text-[10px] font-semibold text-white ring-2 ring-white" title="{{ $m->name }}">{{ initials($m->name) }}</span>@endforeach
            @if($board->members->count() > 5)<span class="grid size-7 place-items-center rounded-full bg-gray-200 text-[10px] font-semibold text-gray-600 ring-2 ring-white">+{{ $board->members->count() - 5 }}</span>@endif
        </div>
        <div class="ml-auto flex flex-wrap items-center gap-2" data-board-toolbar>
            <label class="relative"><span class="sr-only">Search tasks</span>
                <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" data-filter-text placeholder="Search tasks…" class="h-[38px] w-56 rounded-md border border-gray-300 bg-white pl-8 pr-3 text-sm outline-none focus:border-blue-400">
            </label>
            <div class="flex rounded-md border border-gray-300 bg-white p-0.5 text-xs font-semibold" role="group" aria-label="Quick filters">
                @foreach(['all' => 'All', 'mine' => 'Mine', 'due' => 'Due soon', 'overdue' => 'Overdue', 'urgent' => 'High'] as $k => $label)
                    <button type="button" data-filter="{{ $k }}" aria-pressed="{{ $k === 'all' ? 'true' : 'false' }}" class="rounded px-2.5 py-1.5 text-gray-600 hover:bg-gray-100 aria-pressed:bg-blue-600 aria-pressed:text-white">{{ $label }}</button>
                @endforeach
            </div>
            @if($canManage)
                <button type="button" data-open-dialog="board-settings" class="inline-flex h-[38px] items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.53 1.53 0 0 1-2.29.95c-1.37-.84-2.94.73-2.1 2.1.56.91.06 2.1-.95 2.29-1.56.38-1.56 2.6 0 2.98a1.53 1.53 0 0 1 .95 2.29c-.84 1.37.73 2.94 2.1 2.1a1.53 1.53 0 0 1 2.29.95c.38 1.56 2.6 1.56 2.98 0a1.53 1.53 0 0 1 2.29-.95c1.37.84 2.94-.73 2.1-2.1a1.53 1.53 0 0 1 .95-2.29c1.56-.38 1.56-2.6 0-2.98a1.53 1.53 0 0 1-.95-2.29c.84-1.37-.73-2.94-2.1-2.1a1.53 1.53 0 0 1-2.29-.95ZM10 13a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd"/></svg>
                    Manage
                </button>
            @endif
        </div>
    </div>

    {{-- View switch: Kanban | People (who is working on what) --}}
    <div class="mb-3 inline-flex rounded-md border border-gray-300 bg-white p-0.5 text-xs font-semibold" role="group" aria-label="Board view">
        <button type="button" data-board-view="kanban" aria-pressed="true" class="rounded px-3 py-1.5 text-gray-600 hover:bg-gray-100 aria-pressed:bg-gray-800 aria-pressed:text-white">Kanban</button>
        <button type="button" data-board-view="people" aria-pressed="false" class="rounded px-3 py-1.5 text-gray-600 hover:bg-gray-100 aria-pressed:bg-gray-800 aria-pressed:text-white">People · who is doing what</button>
    </div>

    @php
        $allTasks = $board->columns->flatMap(fn ($c) => $c->tasks->map(fn ($t) => ['task' => $t, 'column' => $c]));
        $byPerson = $board->members->map(fn ($m) => [
            'user' => $m,
            'items' => $allTasks->filter(fn ($row) => $row['task']->assignees->contains('id', $m->id))->values(),
        ])->sortByDesc(fn ($g) => $g['items']->reject(fn ($r) => $r['column']->is_done)->count())->values();
        $unassigned = $allTasks->filter(fn ($row) => $row['task']->assignees->isEmpty())->values();
        $accentFor = $board->columns->values()->mapWithKeys(fn ($c, $i) => [$c->id => $kbcAccent($c, $i)]);
    @endphp
    <div id="people-view" class="hidden space-y-4 pb-6">
        @foreach($byPerson->push(['user' => null, 'items' => $unassigned]) as $group)
            @continue(! $group['user'] && $group['items']->isEmpty())
            @php
                $open = $group['items']->reject(fn ($r) => $r['column']->is_done);
                $done = $group['items']->count() - $open->count();
                $overdue = $open->filter(fn ($r) => $r['task']->isOverdue())->count();
            @endphp
            <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center gap-3 border-b border-gray-100 px-4 py-3">
                    @if($group['user'])
                        <span class="relative grid size-10 place-items-center rounded-full bg-indigo-500 text-xs font-semibold text-white">{{ initials($group['user']->name) }}
                            <span class="absolute -bottom-0.5 -right-0.5 size-3 rounded-full ring-2 ring-white {{ $group['user']->last_seen_at && $group['user']->last_seen_at->gt(now()->subMinutes(5)) ? 'bg-emerald-500' : 'bg-gray-300' }}"></span></span>
                        <div class="min-w-0"><p class="font-semibold text-gray-900">{{ $group['user']->name }}</p><p class="text-xs text-gray-500">{{ $group['user']->title ?: $group['user']->roleLabel() }}</p></div>
                    @else
                        <span class="grid size-10 place-items-center rounded-full bg-gray-200 text-gray-500"><svg class="size-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg></span>
                        <div><p class="font-semibold text-gray-900">Not assigned yet</p><p class="text-xs text-gray-500">Pick these up or assign them</p></div>
                    @endif
                    <div class="ml-auto flex gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-blue-700">{{ $open->count() }} open</span>
                        <span class="rounded-full bg-green-50 px-2.5 py-1 text-green-700">{{ $done }} done</span>
                        @if($overdue)<span class="rounded-full bg-red-50 px-2.5 py-1 text-red-700">{{ $overdue }} overdue</span>@endif
                    </div>
                </header>
                @if($group['items']->isEmpty())
                    <p class="px-4 py-4 text-sm text-gray-400">Nothing assigned.</p>
                @else
                    <ul class="divide-y divide-gray-100" role="list">
                        @foreach($group['items']->sortBy(fn ($r) => [$r['column']->is_done ? 1 : 0, $r['task']->due_date?->timestamp ?? PHP_INT_MAX]) as $row)
                            @php [$pl, $pc] = $prio[$row['task']->priority] ?? $prio['normal']; @endphp
                            <li>
                                <button type="button" data-people-open="{{ $row['task']->id }}" class="flex w-full flex-wrap items-center gap-3 px-4 py-2.5 text-left hover:bg-gray-50">
                                    <span class="w-1 self-stretch rounded-full" style="background: {{ $accentFor[$row['column']->id] }}"></span>
                                    <span class="w-16 shrink-0 font-mono text-[11px] text-gray-400">DLT-{{ $row['task']->id }}</span>
                                    <span @class(['min-w-40 flex-1 text-sm font-medium text-gray-900', 'line-through text-gray-400' => $row['column']->is_done])>{{ $row['task']->title }}</span>
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold text-white" style="background: {{ $accentFor[$row['column']->id] }}">{{ $row['column']->name }}</span>
                                    <span class="w-16 text-[11px] font-semibold {{ $pc }}">{{ $pl }}</span>
                                    <span class="w-20 text-right text-[11px] {{ $row['task']->isOverdue() && ! $row['column']->is_done ? 'font-semibold text-red-600' : 'text-gray-500' }}">{{ $row['task']->due_date ? $row['task']->due_date->format('d M') : '—' }}</span>
                                    @if($row['task']->assignees->count() > 1)<span class="text-[11px] text-gray-400" title="{{ $row['task']->assignees->pluck('name')->implode(', ') }}">+{{ $row['task']->assignees->count() - 1 }} with</span>@endif
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    {{-- BOARD: Kanban view --}}
    <div id="kanban" class="flex flex-1 items-start gap-4 overflow-x-auto pb-3" data-move-url="{{ route('admin.tasks.move') }}" data-open-task="{{ $openTask }}">
        @foreach($board->columns as $ci => $column)
            @php $kbc = $kbcAccent($column, $ci); @endphp
            <section data-column-wrap class="kbc-col flex shrink-0 flex-col rounded-xl border border-gray-200 bg-gray-100 p-3 shadow-sm"
                     style="height: calc(100vh - 210px); --kbc-strong: {{ $kbc }}; --kbc-deep: {{ $kbcDeep($kbc) }}; --kbc-soft: {{ $kbcSoft($kbc) }};" aria-label="{{ $column->name }}">
                <div class="mb-4 flex items-center justify-between px-2">
                    <div class="flex items-center gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-700">{{ $column->name }}</h3>
                        <span data-count class="rounded-full bg-gray-200 px-2 py-0.5 text-[10px] font-bold text-gray-600">{{ $column->tasks->count() }}</span>
                    </div>
                    <button type="button" data-new-task="{{ $column->id }}" data-column-name="{{ $column->name }}" class="p-1 text-blue-600 transition hover:text-blue-800" aria-label="Add a task to {{ $column->name }}">
                        <svg class="size-[22px]" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-11.25a.75.75 0 0 0-1.5 0v2.5h-2.5a.75.75 0 0 0 0 1.5h2.5v2.5a.75.75 0 0 0 1.5 0v-2.5h2.5a.75.75 0 0 0 0-1.5h-2.5v-2.5Z" clip-rule="evenodd"/></svg>
                    </button>
                </div>
                <div class="task-list flex-1 space-y-3 overflow-y-auto rounded-lg p-1" data-column="{{ $column->id }}">
                    @foreach($column->tasks as $task)
                        @php
                            [$pLabel, $pColor, $pBars] = $prio[$task->priority] ?? $prio['normal'];
                            $daysLeft = $task->due_date ? now()->startOfDay()->diffInDays($task->due_date->copy()->startOfDay(), false) : null;
                            $swTotal = $task->checklist->count();
                            $swDone = $task->checklist->where('is_done', true)->count();
                            $swOff = round(43.98 * (1 - ($swTotal ? $swDone / $swTotal : 0)), 2);
                            $users = $task->assignees;
                            $maxAv = $users->count() <= 3 ? $users->count() : 2;
                        @endphp
                        <article class="tk-card task-item group cursor-grab select-none rounded-lg border border-gray-200 bg-white active:cursor-grabbing"
                                 data-task="{{ $task->id }}" data-show="{{ route('admin.tasks.show', $task) }}" tabindex="0"
                                 data-search="{{ Str::lower($task->title.' '.implode(' ', $task->labels ?? []).' '.$users->pluck('name')->implode(' ')) }}"
                                 data-mine="{{ $users->contains('id', auth()->id()) ? 1 : 0 }}" data-due="{{ $daysLeft ?? '' }}" data-prio="{{ $task->priority }}"
                                 data-assignees="{{ $users->pluck('id')->implode(',') }}" data-labels="{{ implode(',', $task->labels ?? []) }}"
                                 data-title="{{ $task->title }}" data-due-value="{{ $task->due_date?->format('Y-m-d') }}">

                            {{-- 3-dot menu (hover) --}}
                            <div class="absolute right-1.5 top-1.5 z-10 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                <button type="button" data-card-menu class="rounded p-1.5 text-gray-600 hover:bg-gray-100" aria-label="Task menu">
                                    <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path d="M10 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4zm0 6a2 2 0 110-4 2 2 0 010 4z"/></svg>
                                </button>
                            </div>

                            <p class="tk-title pr-6 text-[15px] font-semibold leading-snug text-gray-900 transition hover:text-blue-600 {{ $column->is_done ? 'line-through decoration-gray-400' : '' }}">{{ $task->title }}</p>
                            @if(! empty($task->labels))
                                <div class="mt-1.5 flex flex-wrap gap-1">@foreach(array_slice($task->labels, 0, 3) as $label)<span class="rounded bg-violet-100 px-1.5 py-0.5 text-[10px] font-medium text-violet-700">{{ Str::limit($label, 14) }}</span>@endforeach @if(count($task->labels) > 3)<span class="text-[10px] font-semibold text-gray-500">+{{ count($task->labels) - 3 }}</span>@endif</div>
                            @endif

                            {{-- ROW 1: priority, due date --}}
                            <div class="tk-meta mt-2 flex items-center gap-1">
                                <button type="button" data-pop="priority" class="inline-flex items-center gap-1 rounded p-1 text-[11px] transition hover:bg-gray-100" title="Priority: {{ $pLabel }}">
                                    <svg class="size-3.5 {{ $pColor }}" viewBox="0 0 24 24" fill="currentColor"><rect x="2" y="15" width="5" height="7" rx="1"/><rect x="9.5" y="9" width="5" height="13" rx="1" @if($pBars < 2) opacity=".25" @endif/><rect x="17" y="3" width="5" height="19" rx="1" @if($pBars < 3) opacity=".25" @endif/></svg>
                                    <span class="text-[10px] font-semibold leading-none tracking-tight {{ $pColor }}">{{ $pLabel }}</span>
                                </button>
                                <button type="button" data-pop="due" class="inline-flex items-center gap-0.5 whitespace-nowrap rounded px-1 py-1 text-[10px] transition hover:bg-gray-100 {{ ! $column->is_done && $daysLeft !== null && $daysLeft < 0 ? 'font-semibold text-red-600' : 'text-gray-600' }}" title="Due date">
                                    <svg class="size-3 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                    <span>{{ $task->due_date ? ($daysLeft === 0 ? 'Today' : ($daysLeft === 1 ? 'Tomorrow' : $task->due_date->format('d M'))) : '' }}</span>
                                </button>
                            </div>

                            {{-- ROW 2: people, then actions --}}
                            <div class="tk-foot flex items-center gap-1">
                                <button type="button" data-pop="assignees" class="inline-flex items-center" title="{{ $users->pluck('name')->implode(', ') ?: 'Unassigned' }}">
                                    @if($users->count())
                                        <span class="flex -space-x-2">@foreach($users->take($maxAv) as $u)<span class="grid size-5 place-items-center rounded-full bg-indigo-500 text-[9px] font-semibold text-white ring-2 ring-white">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>@endforeach</span>
                                        @if($users->count() > 3)<span class="ml-1 rounded-full border border-gray-200 bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600">+{{ $users->count() - 2 }}</span>@endif
                                    @else
                                        <span class="grid size-5 place-items-center rounded-full bg-gray-300 text-gray-500 ring-2 ring-white"><svg class="size-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg></span>
                                    @endif
                                </button>
                                <button type="button" data-pop="labels" class="grid size-6 place-items-center rounded text-gray-400 hover:bg-gray-100 hover:text-gray-700" title="Labels">
                                    <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M17.707 9.293 10.707 2.293A1 1 0 0 0 10 2H3a1 1 0 0 0-1 1v7a1 1 0 0 0 .293.707l7 7a1 1 0 0 0 1.414 0l7-7a1 1 0 0 0 0-1.414ZM5.5 6.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2Z"/></svg>
                                </button>
                                <div class="ml-auto flex shrink-0 items-center gap-0.5">
                                    <button type="button" data-open-tab="comments" class="inline-flex h-6 items-center gap-1 rounded-md pl-1 pr-1.5 text-[11px] font-medium tabular-nums text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800" title="{{ $task->comments_count ? $task->comments_count.' comments' : 'Add a comment' }}">
                                        <svg class="size-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><g transform="translate(0 -0.63)"><path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a9.06 9.06 0 01-2.347-.306l-3.223 1.53a.5.5 0 01-.699-.57l.66-2.752C2.905 13.63 2 11.913 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7z" clip-rule="evenodd"/></g></svg>
                                        @if($task->comments_count)<span>{{ $task->comments_count }}</span>@endif
                                    </button>
                                    <button type="button" data-open-tab="subtasks" class="inline-flex h-6 items-center gap-1 rounded-md pl-1 pr-1.5 text-[11px] font-medium tabular-nums text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800" title="{{ $swTotal ? $swDone.' of '.$swTotal.' sub-tasks done' : 'No sub-tasks yet' }}">
                                        <svg class="size-3.5 shrink-0" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="7" stroke="currentColor" stroke-width="3" opacity="0.25"/><circle cx="10" cy="10" r="7" stroke="currentColor" stroke-width="3" stroke-linecap="round" transform="rotate(-90 10 10)" class="tk-ring-fill {{ $swTotal && $swDone >= $swTotal ? 'text-blue-600' : 'text-blue-500' }}" style="stroke-dasharray: 43.98; stroke-dashoffset: {{ $swOff }};"/></svg>
                                        <span>{{ $swDone }}/{{ $swTotal }}</span>
                                    </button>
                                    <button type="button" data-step="-1" title="Move to previous column" class="inline-flex size-6 items-center justify-center rounded-md text-gray-400 transition-colors hover:bg-gray-100 hover:text-blue-600 disabled:cursor-default disabled:opacity-25" @disabled($loop->parent->first)>
                                        <svg class="size-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </button>
                                    <button type="button" data-step="1" title="Move to next column" class="inline-flex size-6 items-center justify-center rounded-md text-gray-400 transition-colors hover:bg-gray-100 hover:text-blue-600 disabled:cursor-default disabled:opacity-25" @disabled($loop->parent->last)>
                                        <svg class="size-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                    @if($column->tasks->isEmpty())<p data-empty class="px-2 py-6 text-center text-[11px] text-gray-400">No tasks here yet</p>@endif
                </div>
            </section>
        @endforeach
    </div>
</div>

{{-- Card popovers (priority / due / assignees / labels / 3-dot menu) — one shared panel, filled by JS --}}
<div id="tk-pop" class="tk-pop hidden w-52 rounded-lg border border-gray-200 bg-white p-1.5 text-sm shadow-xl" role="menu"></div>

{{-- New task (EON "+" in the column header) --}}
<dialog id="new-task" class="m-auto w-[min(32rem,92vw)] rounded-xl p-0 shadow-2xl backdrop:bg-gray-900/60 backdrop:backdrop-blur-sm">
    <form method="POST" action="{{ route('admin.tasks.store', $board) }}">
        @csrf
        <input type="hidden" name="column_id" data-new-col>
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5">
            <h2 class="font-semibold text-gray-800">New task <span class="font-normal text-gray-400">in <span data-new-col-name></span></span></h2>
            <button type="button" data-dialog-close class="text-xl leading-none text-gray-400 hover:text-gray-700" aria-label="Close">&times;</button>
        </div>
        <div class="space-y-3 p-5">
            <input name="title" required maxlength="255" placeholder="Task title" autofocus class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm outline-none focus:border-blue-400" aria-label="Task title">
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-5 py-3">
            <button type="button" data-dialog-close class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">Cancel</button>
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Create task</button>
        </div>
    </form>
</dialog>

@if($canManage)
    <dialog id="board-settings" class="m-auto w-[min(56rem,94vw)] rounded-xl p-0 shadow-2xl backdrop:bg-gray-900/60">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-3.5">
            <h2 class="font-semibold text-gray-800">Manage board</h2>
            <button type="button" data-dialog-close class="text-xl leading-none text-gray-400 hover:text-gray-700" aria-label="Close">&times;</button>
        </div>
        <div class="grid gap-6 p-5 lg:grid-cols-2">
            <x-admin::panel title="Columns">
                <ul class="space-y-2" role="list">
                    @foreach($board->columns as $column)
                        <li class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.columns.update', $column) }}" class="flex flex-1 items-center gap-2">@csrf @method('PUT')
                                <input name="name" value="{{ $column->name }}" required maxlength="80" class="field-control mt-0 min-w-0 flex-1 py-1.5 text-sm" aria-label="Column name">
                                <label class="flex items-center gap-1 text-xs text-navy-500"><input type="checkbox" name="is_done" value="1" @checked($column->is_done)> done</label>
                                <button class="text-xs font-semibold text-river-700">Save</button>
                            </form>
                            <form method="POST" action="{{ route('admin.columns.move', $column) }}">@csrf<input type="hidden" name="direction" value="-1"><button class="px-1 text-navy-500" aria-label="Move left">&larr;</button></form>
                            <form method="POST" action="{{ route('admin.columns.move', $column) }}">@csrf<input type="hidden" name="direction" value="1"><button class="px-1 text-navy-500" aria-label="Move right">&rarr;</button></form>
                            <form method="POST" action="{{ route('admin.columns.destroy', $column) }}" data-confirm="Remove this column?">@csrf @method('DELETE')<button class="text-xs text-red-700">Remove</button></form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.boards.columns.store', $board) }}" class="mt-4 flex gap-2">@csrf
                    <input name="name" required maxlength="80" placeholder="New column" class="field-control mt-0 flex-1 py-1.5 text-sm" aria-label="New column name">
                    <x-button variant="outline" size="xs">Add column</x-button>
                </form>
            </x-admin::panel>
            <x-admin::panel title="Members">
                <ul class="space-y-2" role="list">
                    @foreach($board->members as $m)
                        <li class="flex items-center justify-between text-sm"><span>{{ $m->name }} <span class="text-xs text-navy-400">{{ $m->roleLabel() }}</span></span>
                            <form method="POST" action="{{ route('admin.boards.members.destroy', [$board, $m]) }}" data-confirm="Remove {{ $m->name }} from this board?">@csrf @method('DELETE')<button class="text-xs text-red-700">Remove</button></form>
                        </li>
                    @endforeach
                </ul>
                @if($candidates->isNotEmpty())
                    <form method="POST" action="{{ route('admin.boards.members.store', $board) }}" class="mt-4 flex gap-2">@csrf
                        <select name="user_id" class="field-control mt-0 py-1.5 text-sm" aria-label="Add a member">@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        <x-button variant="outline" size="xs">Add member</x-button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.boards.destroy', $board) }}" class="mt-6" data-confirm="Archive this board? It disappears from everyone's list.">@csrf @method('DELETE')<button class="text-xs text-red-700">Archive board</button></form>
            </x-admin::panel>
        </div>
    </dialog>
@endif

{{-- Task drawer (content loaded by workspace.js) --}}
<div id="task-drawer" class="fixed inset-y-0 right-0 z-50 hidden w-full max-w-4xl overflow-y-auto bg-white shadow-2xl ring-1 ring-slate-200" role="dialog" aria-modal="true" aria-label="Task details">
    <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white/90 px-4 py-2.5 backdrop-blur">
        <button type="button" data-drawer-close class="grid size-9 place-items-center rounded-full text-slate-600 hover:bg-slate-100" aria-label="Close">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </button>
        <button type="button" data-copy-link class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">Copy link</button>
    </div>
    <div id="task-drawer-body" class="px-6 pb-12 pt-5 sm:px-8"></div>
</div>
</x-admin::layout>
