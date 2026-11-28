<x-admin::layout title="Resolutions & polls">
    <x-admin::page-header title="Resolutions & polls" description="Vote on resolutions and polls addressed to you. Results lock at the deadline.">
        @can('polls.manage')<x-button variant="dark" size="sm" icon-left="plus" :href="route('admin.polls.create')">New resolution or poll</x-button>@endcan
    </x-admin::page-header>

    @foreach(['open' => ['Open for voting', $open], 'closed' => ['Closed', $closed]] as $key => [$label, $rows])
        <x-admin::panel :title="$label" class="mb-6" :padding="false">
            <ul class="divide-y divide-navy-100" role="list">
                @forelse($rows as $p)
                    <li><a href="{{ route('admin.polls.show', $p) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-navy-50/60">
                        <span><span class="block text-sm font-medium text-navy-900">{{ $p->title }}</span>
                            <span class="text-xs text-navy-500">{{ ucfirst($p->type) }} · {{ $key === 'open' ? 'closes '.dhaka_time($p->deadline_at) : ($p->result['outcome'] ?? 'closed') }}</span></span>
                        @if($key === 'open')<x-admin::badge :tone="in_array($p->id, $votedIds) ? 'green' : 'amber'">{{ in_array($p->id, $votedIds) ? 'You voted' : 'Awaiting your vote' }}</x-admin::badge>@endif
                    </a></li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-navy-500">Nothing here.</li>
                @endforelse
            </ul>
        </x-admin::panel>
    @endforeach
</x-admin::layout>
