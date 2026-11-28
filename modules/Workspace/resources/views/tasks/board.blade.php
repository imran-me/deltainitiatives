<x-admin::layout :title="$board->name">
    <x-admin::page-header :title="$board->name" :description="$board->description" :back="route('admin.boards.index')" back-label="Boards">
        <div class="flex -space-x-2">
            @foreach($board->members->take(6) as $m)<x-avatar :name="$m->name" size="size-8" class="rounded-lg text-[0.65rem] ring-2 ring-white" title="{{ $m->name }}" />@endforeach
        </div>
    </x-admin::page-header>

    <div id="kanban" class="flex items-start gap-4 overflow-x-auto pb-4" data-move-url="{{ route('admin.tasks.move') }}" data-open-task="{{ $openTask }}">
        @foreach($board->columns as $column)
            <section class="w-72 shrink-0 rounded-2xl bg-navy-50/70 p-3 ring-1 ring-navy-100" aria-label="{{ $column->name }}">
                <header class="mb-3 flex items-center justify-between px-1">
                    <h2 class="text-sm font-semibold text-navy-900">{{ $column->name }} <span class="ml-1 text-xs font-normal text-navy-400">{{ $column->tasks->count() }}</span></h2>
                </header>
                <div class="min-h-12 space-y-2" data-column="{{ $column->id }}">
                    @foreach($column->tasks as $task)
                        <article draggable="true" data-task="{{ $task->id }}" data-show="{{ route('admin.tasks.show', $task) }}" tabindex="0"
                                 class="cursor-grab rounded-xl bg-white p-3 text-sm shadow-sm ring-1 ring-navy-100 hover:ring-river-400">
                            <p class="font-medium text-navy-900">{{ $task->title }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                @if($task->priority !== 'normal')<x-admin::badge :tone="['low' => 'slate', 'high' => 'amber', 'urgent' => 'red'][$task->priority] ?? 'slate'">{{ ucfirst($task->priority) }}</x-admin::badge>@endif
                                @if($task->due_date)<span @class(['text-navy-500', '!text-red-700 font-semibold' => $task->isOverdue()])>Due {{ $task->due_date->format('j M') }}</span>@endif
                                @if($task->checklist->count())<span class="text-navy-500">{{ $task->checklist->where('is_done', true)->count() }}/{{ $task->checklist->count() }}</span>@endif
                                @foreach($task->labels ?? [] as $label)<x-admin::badge tone="teal">{{ $label }}</x-admin::badge>@endforeach
                            </div>
                            @if($task->assignees->isNotEmpty())
                                <div class="mt-2 flex -space-x-1.5">@foreach($task->assignees as $a)<x-avatar :name="$a->name" size="size-6" class="rounded-md text-[0.55rem] ring-2 ring-white" />@endforeach</div>
                            @endif
                        </article>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.tasks.store', $board) }}" class="mt-3 flex gap-2">
                    @csrf
                    <input type="hidden" name="column_id" value="{{ $column->id }}">
                    <input name="title" required maxlength="255" placeholder="Add a task" aria-label="New task in {{ $column->name }}" class="field-control mt-0 min-w-0 flex-1 py-1.5 text-sm">
                    <button class="rounded-lg bg-navy-900 px-3 text-sm font-semibold text-white" aria-label="Add task">+</button>
                </form>
            </section>
        @endforeach
    </div>

    @if($canManage)
        <div class="mt-8 grid gap-6 lg:grid-cols-2">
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
    @endif

    {{-- Task drawer (content loaded by workspace.js) --}}
    <div id="task-drawer" class="fixed inset-y-0 right-0 z-50 hidden w-full max-w-xl overflow-y-auto bg-white shadow-2xl ring-1 ring-navy-100" role="dialog" aria-modal="true" aria-label="Task details">
        <div class="flex justify-end p-3"><button type="button" data-drawer-close class="rounded-lg px-3 py-1.5 text-sm text-navy-600 ring-1 ring-navy-200">Close</button></div>
        <div id="task-drawer-body" class="px-6 pb-10"></div>
    </div>
</x-admin::layout>
