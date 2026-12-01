<x-admin::layout title="Directory">
    @php($me = auth()->user())
    <x-admin::page-header title="Team directory" description="Your team. Only signed-in staff can see this page.">
        <x-button :href="route('admin.profile.edit')" variant="outline" size="sm" icon-left="user">Edit my profile</x-button>
    </x-admin::page-header>

    <form method="GET" action="{{ route('admin.directory.index') }}" class="mb-6 flex max-w-md gap-2" role="search">
        <input name="q" value="{{ request('q') }}" class="field-control mt-0 flex-1 py-2 text-sm" placeholder="Search by name or title" aria-label="Search people">
        <x-button variant="outline" size="sm">Search</x-button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($people as $p)
            @php($online = $p->last_seen_at && $p->last_seen_at->gt(now()->subMinutes(5)))
            <article class="flex gap-4 rounded-2xl bg-white p-4 ring-1 ring-navy-100">
                <x-staff-avatar :user="$p" size="xl" />
                <div class="min-w-0 flex-1">
                    <p class="leading-snug font-semibold wrap-anywhere text-navy-900">{{ $p->name }}</p>
                    <p class="text-sm wrap-anywhere text-navy-600">{{ $p->title ?: $p->roleLabel() }}</p>
                    @if($p->phone)<p class="text-sm text-navy-600"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $p->phone) }}">{{ $p->phone }}</a></p>@endif
                    <p class="mt-1 flex items-center gap-1.5 text-xs text-navy-400"><span @class(['inline-block size-2 rounded-full', 'bg-emerald-500' => $online, 'bg-navy-200' => ! $online])></span>{{ $online ? 'Online now' : ($p->last_seen_at ? 'Last seen '.$p->last_seen_at->diffForHumans() : 'Not seen yet') }}</p>
                    @if(! $p->is($me) && $me->can('messages.use') && $p->hasPermission('messages.use'))
                        <form method="POST" action="{{ route('admin.messages.dm', $p) }}" class="mt-2">@csrf <x-button variant="outline" size="xs" icon-left="send">Message</x-button></form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</x-admin::layout>
