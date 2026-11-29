<x-admin::layout title="Access requests">
    <x-admin::page-header title="Access requests" description="People who registered themselves. Their password works only after you approve them. Board of Directors, Admin and Super Admin roles can only be approved by a Super Admin." :back="route('admin.users.index')" back-label="Users & roles" />

    <x-admin::panel :title="'Waiting for approval ('.$pending->count().')'" :padding="false">
        @forelse($pending as $p)
            @php $canDecide = \Modules\Users\Models\User::canAssign(auth()->user(), (string) $p->requested_role); @endphp
            <div class="flex flex-wrap items-start gap-4 border-b border-navy-100 px-5 py-4 last:border-0">
                <x-avatar :name="$p->name" size="size-11" class="shrink-0 rounded-full text-xs" />
                <div class="min-w-56 flex-1">
                    <p class="font-semibold text-navy-900">{{ $p->name }} <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-amber-200">Pending</span></p>
                    <p class="text-sm text-navy-600">{{ $p->email }}@if($p->phone) · {{ $p->phone }}@endif @if($p->title) · {{ $p->title }}@endif</p>
                    <p class="mt-1 text-sm">Asked for: <strong>{{ config('users.roles.'.$p->requested_role.'.label') ?? $p->requested_role }}</strong> <span class="text-navy-400">· {{ $p->created_at->diffForHumans() }}</span></p>
                    @if($p->request_note)<p class="mt-1 rounded-lg bg-navy-50 px-3 py-2 text-sm text-navy-700">“{{ $p->request_note }}”</p>@endif
                </div>
                @if($canDecide)
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.users.approve', $p) }}" class="flex items-center gap-2">@csrf
                            <select name="role" class="field-control mt-0 py-2 text-sm" aria-label="Role for {{ $p->name }}">
                                @foreach($roles as $key => $label)<option value="{{ $key }}" @selected($key === $p->requested_role)>{{ $label }}</option>@endforeach
                            </select>
                            <x-button variant="dark" size="sm" icon-left="check">Approve</x-button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.reject', $p) }}" class="flex items-center gap-2" data-confirm="Decline the request from {{ $p->name }}?">@csrf
                            <input name="review_note" maxlength="500" placeholder="Reason (optional)" class="field-control mt-0 w-44 py-2 text-sm" aria-label="Reason">
                            <x-button variant="outline" size="sm">Decline</x-button>
                        </form>
                    </div>
                @else
                    <p class="max-w-56 text-xs text-navy-500">Only a Super Admin can approve a {{ config('users.roles.'.$p->requested_role.'.label') }} account.</p>
                @endif
            </div>
        @empty
            <x-admin::empty title="No pending requests" text="New sign-ups appear here." />
        @endforelse
    </x-admin::panel>

    <x-admin::panel title="How people join" class="mt-6">
        <ol class="list-decimal space-y-1 pl-5 text-sm text-navy-700">
            <li>Send them the link <code class="rounded bg-navy-50 px-1.5 py-0.5">{{ route('admin.register') }}</code> (also on the sign-in page as "Request access").</li>
            <li>They fill in name, e-mail and role, and choose their own password.</li>
            <li>You approve here (you can change the role). They get an e-mail and can sign in at once.</li>
        </ol>
        <p class="mt-3 text-sm text-navy-600">You can still add someone yourself with <a href="{{ route('admin.users.create') }}" class="font-semibold text-river-700 hover:underline">Add user</a>.</p>
    </x-admin::panel>

    @if($recent->isNotEmpty())
        <x-admin::panel title="Recently decided" class="mt-6" :padding="false">
            <ul class="divide-y divide-navy-100 text-sm" role="list">
                @foreach($recent as $r)
                    <li class="flex flex-wrap items-center gap-2 px-5 py-2.5">
                        <span class="font-medium text-navy-900">{{ $r->name }}</span><span class="text-navy-500">{{ $r->email }}</span>
                        <span @class(['ml-auto rounded-full px-2 py-0.5 text-[11px] font-semibold', 'bg-green-50 text-green-700' => $r->approval_status === 'approved', 'bg-red-50 text-red-700' => $r->approval_status === 'rejected'])>{{ $r->approval_status === 'approved' ? 'Approved as '.$r->roleLabel() : 'Declined' }}</span>
                        <span class="text-xs text-navy-400">by {{ $r->reviewer?->name ?? '—' }} · {{ $r->reviewed_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-admin::panel>
    @endif
</x-admin::layout>
