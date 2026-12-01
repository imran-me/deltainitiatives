<x-admin::layout title="Alerts">
    <x-admin::page-header title="Alerts" :description="auth()->user()->hasPermission('dashboard.view') ? 'Messages, mentions, tasks and post decisions.' : 'Decisions about your posts, and replies to you.'">
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf <x-button variant="outline" size="sm" icon-left="check">Mark all read</x-button></form>
    </x-admin::page-header>

    {{-- "On" is compared with this account's own devices, so it is right on a shared computer too. --}}
    @php($staff = auth()->user()->hasPermission('dashboard.view'))

    @if($staff)
        <details class="alerts-setup mb-6 scroll-mt-20" data-alerts-setup>
        <summary><x-icon name="bell" class="size-5 text-river-700" /><span class="min-w-0"><b>Alert settings and phone app</b><span data-alerts-summary></span></span></summary>
        <div class="pt-4">
    <x-admin::panel title="Alerts on this device" description="Messages, mentions and tasks, even when Delta is closed." class="mb-6 scroll-mt-20" id="push-panel"
            data-alerts data-vapid="{{ $vapidPublic }}" data-endpoints="{{ $deviceHashes->toJson() }}"
            data-subscribe="{{ route('admin.push.subscribe') }}" data-unsubscribe="{{ route('admin.push.unsubscribe') }}" data-test="{{ route('admin.push.test') }}">

            <div class="alerts-state" data-state="checking" data-alerts-box>
                <x-icon name="bell" class="mt-0.5 size-5 text-river-700" />
                <div class="min-w-0 flex-1" role="status">
                    <p class="text-sm font-semibold text-navy-900" data-alerts-title>Checking this device…</p>
                    <p class="mt-1 text-sm leading-relaxed text-navy-700" data-alerts-text><noscript>Turn on JavaScript to set up alerts.</noscript></p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary btn-sm" data-alerts-on hidden>Turn on alerts</button>
                <button type="button" class="btn btn-primary btn-sm" data-alerts-test hidden>Send a test alert</button>
                <button type="button" class="btn btn-secondary btn-sm" data-alerts-off hidden>Turn off on this device</button>
                <button type="button" class="btn btn-secondary btn-sm" data-alerts-retry hidden>Check again</button>
            </div>
            <p class="mt-3 text-sm text-navy-700" role="status" data-alerts-result></p>

            <form method="POST" action="{{ route('admin.notifications.preferences') }}" class="mt-6 border-t border-navy-100 pt-4">
                @csrf @method('PUT')
                <fieldset>
                    <legend class="text-sm font-semibold text-navy-900">What to send me</legend>
                    <div class="mt-1 grid sm:grid-cols-2">
                        @foreach(['push_dms' => 'Messages (alerts)', 'push_mentions' => 'Mentions (alerts)', 'push_tasks' => 'Tasks, meetings and polls (alerts)', 'digest_email' => 'Daily task summary (e-mail)'] as $field => $label)
                            <label class="flex min-h-11 items-center gap-3 text-sm text-navy-800"><input type="checkbox" name="{{ $field }}" value="1" @checked(auth()->user()->{$field}) class="size-5 accent-river-600"> {{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <x-button variant="outline" size="sm" class="mt-3">Save choices</x-button>
            </form>
        </x-admin::panel>

        <x-admin::panel title="Add Delta to your phone or computer" description="It opens from its own icon, like an app." class="mb-6 scroll-mt-20" id="install-panel">
            <button type="button" data-install hidden class="btn btn-primary btn-sm mb-2">Add Delta to this device</button>
            <p class="pb-2 text-sm font-semibold text-river-700" data-installed hidden>You're using the Delta app on this device.</p>
            <div class="divide-y divide-navy-100">
                <details class="alerts-steps" data-steps="android">
                    <summary>Android phone (Chrome)</summary>
                    <ol>
                        <li>Open this page in Chrome. Tap the <b>⋮</b> menu.</li>
                        <li>Tap <b>Add to Home screen</b> or <b>Install app</b> (the wording depends on your phone), then confirm.</li>
                        <li>Open Delta from its new icon. Sign in if it asks.</li>
                        <li>Go to <b>Alerts</b>, tap <b>Turn on alerts</b>, then <b>Allow</b>.</li>
                    </ol>
                </details>
                <details class="alerts-steps" data-steps="ios">
                    <summary>iPhone and iPad (Safari)</summary>
                    <ol>
                        <li>Alerts need iOS or iPadOS 16.4 or later. Open this page in Safari.</li>
                        <li>Tap <b>Share</b>. If you can't see it, look in the <b>•••</b> menu.</li>
                        <li>Scroll down and tap <b>Add to Home Screen</b>. If you see <b>Open as Web App</b>, keep it on. Tap <b>Add</b>.</li>
                        <li>Open Delta from its new icon, not from Safari. Sign in if it asks.</li>
                        <li>Go to <b>Alerts</b>, tap <b>Turn on alerts</b>, then <b>Allow</b>.</li>
                    </ol>
                </details>
                <details class="alerts-steps" data-steps="computer">
                    <summary>Computer</summary>
                    <ol>
                        <li>You don't need to install Delta to get alerts. Choose <b>Turn on alerts</b> above, then <b>Allow</b>.</li>
                        <li>To add the app in Chrome or Edge, look for the install icon in the address bar or the browser menu. Not every browser offers this.</li>
                        <li>If no alerts arrive, allow your browser's notifications in the computer's settings. The browser may need to be running.</li>
                    </ol>
                </details>
            </div>
        </x-admin::panel>
        </div>
    </details>
    @else
        {{-- Feed Members get post decisions, comments and replies. The server never pushes those, so there is no switch. --}}
        <x-admin::panel title="About your alerts" class="mb-6">
            <p class="text-sm leading-relaxed text-navy-700">Decisions about your posts, and comments and replies for you, appear here. We don't send them to your phone or computer.</p>
            <x-button :href="route('feed.index')" variant="outline" size="sm" icon-left="arrow-left" class="mt-4">Back to the feed</x-button>
        </x-admin::panel>
    @endif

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
