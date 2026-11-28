<x-admin::layout title="Notifications">
    <x-admin::page-header title="Notifications" description="Assignments, mentions, direct messages and post decisions.">
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf <x-button variant="outline" size="sm" icon-left="check">Mark all read</x-button></form>
    </x-admin::page-header>

    <x-admin::panel title="Device notifications" description="Get a push on this phone or computer even when the site is closed. On iPhone, add this site to your Home Screen first." class="mb-6"
        id="push-panel" data-vapid="{{ $vapidPublic }}" data-subscribe="{{ route('admin.push.subscribe') }}" data-unsubscribe="{{ route('admin.push.unsubscribe') }}">
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" data-push-toggle class="inline-flex rounded-full bg-navy-900 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-800 disabled:opacity-60" @disabled(! $vapidPublic)>Turn on notifications</button>
            <p class="text-xs text-navy-500" data-push-status>@if(! $vapidPublic)Push is not configured on this server yet.@else{{ $devices }} device(s) registered.@endif</p>
        </div>
        <form method="POST" action="{{ route('admin.notifications.preferences') }}" class="mt-5 flex flex-wrap items-center gap-5 border-t border-navy-100 pt-4 text-sm">
            @csrf @method('PUT')
            <label class="flex items-center gap-2"><input type="checkbox" name="push_dms" value="1" @checked(auth()->user()->push_dms) class="accent-river-600"> Messages and direct messages</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="push_mentions" value="1" @checked(auth()->user()->push_mentions) class="accent-river-600"> Mentions</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="digest_email" value="1" @checked(auth()->user()->digest_email) class="accent-river-600"> Daily task e-mail digest</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="push_tasks" value="1" @checked(auth()->user()->push_tasks) class="accent-river-600"> Tasks</label>
            <x-button variant="outline" size="xs">Save</x-button>
        </form>
    </x-admin::panel>

    <x-admin::panel :padding="false">
        @forelse($notifications as $n)
            @if($loop->first)<ul class="divide-y divide-navy-100" role="list">@endif
            <li><a href="{{ route('admin.notifications.open', $n->id) }}" @class(['block px-5 py-3.5 hover:bg-navy-50/60', 'bg-river-50/50' => ! $n->read_at])>
                <p class="text-sm font-medium text-navy-900">{{ $n->data['title'] ?? 'Notification' }}</p>
                <p class="text-sm text-navy-600">{{ $n->data['body'] ?? '' }}</p>
                <p class="mt-0.5 text-xs text-navy-400">{{ $n->created_at->diffForHumans() }}</p></a></li>
            @if($loop->last)</ul>@endif
        @empty
            <p class="px-6 py-10 text-center text-sm text-navy-500">You are all caught up.</p>
        @endforelse
    </x-admin::panel>
</x-admin::layout>
