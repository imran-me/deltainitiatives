{{-- Use once: on the dashboard, under the page header, above the numbers. <x-admin::alerts-nudge />
     JS shows it only when alerts are off, or when an iPhone/iPad needs the Home Screen step.
     It never asks for permission. "Not now" hides it for 30 days in this browser. --}}
@if(config('workspace.vapid.public') && auth()->user()->hasPermission('dashboard.view'))
    <aside class="mb-6 flex flex-col gap-3 rounded-2xl bg-white p-4 ring-1 ring-navy-100 sm:flex-row sm:items-center" aria-label="Set up alerts" hidden
        data-alerts-nudge data-vapid="{{ config('workspace.vapid.public') }}"
        data-endpoints="{{ \Modules\Workspace\Models\PushSubscription::query()->where('user_id', auth()->id())->pluck('endpoint_hash')->toJson() }}">
        <x-icon name="bell" class="hidden size-5 text-river-700 sm:block" />
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-navy-900">Get alerts on this device</p>
            <p class="text-sm text-navy-600">Know when someone messages you or gives you a task.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('admin.notifications.index').'#push-panel'" variant="primary" size="sm">Set up alerts</x-button>
            <button type="button" class="btn btn-text btn-sm" data-nudge-dismiss>Not now</button>
        </div>
    </aside>
@endif
