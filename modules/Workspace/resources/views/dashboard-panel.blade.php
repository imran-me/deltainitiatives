<x-admin::panel title="Due soon" description="Your open tasks, soonest first" :padding="false">
    <x-slot:actions><a href="{{ route('admin.tasks.mine') }}" class="text-xs font-medium text-river-700 hover:underline">My tasks</a></x-slot:actions>
    @if($tasks->isEmpty())
        <p class="px-6 py-8 text-center text-sm text-navy-500">No open tasks assigned to you.</p>
    @else
        <ul class="divide-y divide-navy-100" role="list">
            @foreach($tasks as $task)
                <li><a href="{{ route('admin.boards.show', [$task->board_id, 'task' => $task->id]) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-navy-50/60">
                    <span class="truncate">{{ $task->title }} <span class="text-xs text-navy-400">· {{ $task->board->name }}</span></span>
                    @if($task->due_date)<span @class(['shrink-0 text-xs text-navy-500', '!text-red-700 font-semibold' => $task->isOverdue()])>{{ $task->due_date->format('j M') }}</span>@endif
                </a></li>
            @endforeach
        </ul>
    @endif
</x-admin::panel>
