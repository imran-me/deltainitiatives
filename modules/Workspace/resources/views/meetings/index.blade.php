<x-admin::layout title="Meetings">
    <x-admin::page-header title="Meetings" :description="(auth()->user()->can('meetings.manage') ? 'All co-founder and team meetings.' : 'Meetings you are invited to.').' Times are Bangladesh time.'">
        @can('meetings.manage')<x-button variant="dark" size="sm" icon-left="plus" :href="route('admin.meetings.create')">Schedule a meeting</x-button>@endcan
    </x-admin::page-header>

    @foreach(['upcoming' => ['Upcoming', $upcoming], 'past' => ['Past', $past]] as [$label, $rows])
        <x-admin::panel :title="$label" class="mb-6" :padding="false">
            <ul class="divide-y divide-navy-100" role="list">
                @forelse($rows as $m)
                    <li><a href="{{ route('admin.meetings.show', $m) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 hover:bg-navy-50/60">
                        <span><span class="block text-sm font-medium text-navy-900">{{ $m->title }}</span><span class="text-xs text-navy-500">{{ dhaka_time($m->starts_at) }}@if($m->location) · {{ $m->location }}@endif</span></span>
                        @if($m->online_url)<x-admin::badge tone="blue">Online</x-admin::badge>@endif
                    </a></li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-navy-500">No {{ strtolower($label) }} meetings.</li>
                @endforelse
            </ul>
        </x-admin::panel>
    @endforeach
</x-admin::layout>
