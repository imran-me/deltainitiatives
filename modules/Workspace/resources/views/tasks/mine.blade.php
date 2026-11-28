<x-admin::layout title="My tasks">
    <x-admin::page-header title="My tasks" description="Open tasks assigned to you across your boards, soonest due first.">
        <x-button variant="outline" size="sm" icon-left="columns" :href="route('admin.boards.index')">Boards</x-button>
    </x-admin::page-header>

    <x-admin::panel :padding="false">
        @if($tasks->isEmpty())
            <p class="px-6 py-10 text-center text-sm text-navy-500">Nothing assigned to you right now.</p>
        @else
            <ul class="divide-y divide-navy-100" role="list">
                @foreach($tasks as $task)
                    <li><a href="{{ route('admin.boards.show', [$task->board_id, 'task' => $task->id]) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 hover:bg-navy-50/60">
                        <span class="min-w-0"><span class="block truncate text-sm font-medium text-navy-900">{{ $task->title }}</span>
                            <span class="text-xs text-navy-500">{{ $task->board->name }} · {{ $task->column->name }}</span></span>
                        <span class="flex shrink-0 items-center gap-2 text-xs">
                            @if($task->priority !== 'normal')<x-admin::badge :tone="['low' => 'slate', 'high' => 'amber', 'urgent' => 'red'][$task->priority] ?? 'slate'">{{ ucfirst($task->priority) }}</x-admin::badge>@endif
                            @if($task->due_date)<span @class(['text-navy-500', 'font-semibold text-red-700' => $task->isOverdue()])>{{ $task->isOverdue() ? 'Overdue · ' : 'Due ' }}{{ $task->due_date->format('j M') }}</span>@endif
                        </span></a></li>
                @endforeach
            </ul>
        @endif
    </x-admin::panel>
</x-admin::layout>
