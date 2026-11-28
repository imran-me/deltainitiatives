<x-admin::layout title="Task boards">
    <x-admin::page-header title="Task boards" description="Shared Kanban boards. You only see boards you are a member of.">
        <x-button variant="outline" size="sm" icon-left="clipboard-list" :href="route('admin.tasks.mine')">My tasks</x-button>
    </x-admin::page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($boards as $board)
            <a href="{{ route('admin.boards.show', $board) }}" class="rounded-2xl bg-white p-5 ring-1 ring-navy-100 transition hover:ring-river-400">
                <p class="font-semibold text-navy-900">{{ $board->name }}</p>
                @if($board->description)<p class="mt-1 line-clamp-2 text-sm text-navy-500">{{ $board->description }}</p>@endif
                <p class="mt-3 text-xs text-navy-400">{{ $board->tasks_count }} tasks · {{ $board->members_count }} members</p>
            </a>
        @empty
            <p class="text-sm text-navy-500">You are not on any board yet.</p>
        @endforelse
    </div>

    @if($archived->isNotEmpty())
        <x-admin::panel title="Archived boards" class="mt-8 max-w-xl" :padding="false">
            <ul class="divide-y divide-navy-100" role="list">
                @foreach($archived as $board)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                        <span>{{ $board->name }} <span class="text-xs text-navy-400">archived {{ $board->archived_at->diffForHumans() }}</span></span>
                        <form method="POST" action="{{ route('admin.boards.restore', $board) }}">@csrf <x-button variant="outline" size="xs">Restore</x-button></form>
                    </li>
                @endforeach
            </ul>
        </x-admin::panel>
    @endif

    @can('tasks.manage')
        <x-admin::panel title="New board" class="mt-8 max-w-xl">
            <form method="POST" action="{{ route('admin.boards.store') }}" class="space-y-4">
                @csrf
                <x-form.input name="name" label="Board name" required />
                <x-form.textarea name="description" label="Description" rows="2" />
                <x-button variant="dark" size="sm" icon-left="plus">Create board</x-button>
                <p class="text-xs text-navy-500">Starts with To do, In progress, Review and Done. You can rename or add columns afterwards.</p>
            </form>
        </x-admin::panel>
    @endcan
</x-admin::layout>
