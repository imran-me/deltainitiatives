<x-admin::layout title="Search">
    <x-admin::page-header title="Search" description="Posts, tasks and messages you are allowed to see." />

    <form method="GET" action="{{ route('admin.search') }}" class="mb-6 flex max-w-xl gap-2" role="search">
        <input name="q" value="{{ $term }}" minlength="2" required class="field-control mt-0 flex-1 py-2 text-sm" placeholder="Search…" aria-label="Search">
        <x-button variant="dark" size="sm" icon-left="search">Search</x-button>
    </form>

    @if(mb_strlen($term) < 2)
        <p class="text-sm text-navy-500">Type at least two characters.</p>
    @else
        <div class="space-y-6">
            <x-admin::panel title="Tasks" :padding="false">
                <ul class="divide-y divide-navy-100" role="list">
                    @forelse($results['tasks'] as $t)<li><a class="block px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ route('admin.boards.show', [$t->board_id, 'task' => $t->id]) }}">{{ $t->title }} <span class="text-xs text-navy-400">· {{ $t->board->name }}</span></a></li>
                    @empty<li class="px-5 py-3 text-sm text-navy-500">No tasks found.</li>@endforelse
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Messages" :padding="false">
                <ul class="divide-y divide-navy-100" role="list">
                    @forelse($results['messages'] as $m)<li><a class="block px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ route('admin.messages.show', $m->channel_id) }}"><span class="font-medium">{{ $m->user?->name }}</span> in {{ $m->channel->titleFor($user) }}: {{ \Illuminate\Support\Str::limit(\Modules\Workspace\Services\Mentions::plain($m->body), 140) }}</a></li>
                    @empty<li class="px-5 py-3 text-sm text-navy-500">No messages found.</li>@endforelse
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Meetings" :padding="false">
                <ul class="divide-y divide-navy-100" role="list">
                    @forelse($results['meetings'] as $m)<li><a class="block px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ route('admin.meetings.show', $m) }}">{{ $m->title }} <span class="text-xs text-navy-400">· {{ dhaka_time($m->starts_at) }}</span></a></li>
                    @empty<li class="px-5 py-3 text-sm text-navy-500">No meetings found.</li>@endforelse
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Documents" :padding="false">
                <ul class="divide-y divide-navy-100" role="list">
                    @forelse($results['documents'] as $d)<li><a class="block px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ route('admin.documents.show', $d) }}">{{ $d->title }}</a></li>
                    @empty<li class="px-5 py-3 text-sm text-navy-500">No documents found.</li>@endforelse
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Posts" :padding="false">
                <ul class="divide-y divide-navy-100" role="list">
                    @forelse($results['posts'] as $p)<li><a class="block px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ $p->submitted_by === $user->id && in_array($p->status, ['draft', 'rejected']) ? route('admin.posts.edit', $p) : ($user->can('posts.approve') ? route('admin.posts.queue') : route('admin.posts.index')) }}">{{ \Illuminate\Support\Str::limit($p->body, 140) }} <x-admin::badge class="ml-1">{{ $p->status }}</x-admin::badge></a></li>
                    @empty<li class="px-5 py-3 text-sm text-navy-500">No posts found.</li>@endforelse
                </ul>
            </x-admin::panel>
        </div>
    @endif
</x-admin::layout>
