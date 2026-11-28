<x-admin::layout :title="$meeting->title">
    @php($me = auth()->user())
    <x-admin::page-header :title="$meeting->title" :description="dhaka_time($meeting->starts_at).($meeting->location ? ' · '.$meeting->location : '')" :back="route('admin.meetings.index')" back-label="Meetings">
        @can('meetings.manage')
            <x-button variant="outline" size="sm" icon-left="pencil" :href="route('admin.meetings.edit', $meeting)">Edit</x-button>
        @endcan
        @if($meeting->online_url)<x-button variant="dark" size="sm" icon-left="external-link" :href="$meeting->online_url">Join online</x-button>@endif
    </x-admin::page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if($meeting->description)<x-admin::panel title="About"><p class="text-sm whitespace-pre-line text-navy-800">{{ $meeting->description }}</p></x-admin::panel>@endif

            <x-admin::panel title="Agenda">
                <ol class="list-decimal space-y-1 pl-5 text-sm text-navy-800">@forelse($meeting->agenda as $a)<li>{{ $a->title }}</li>@empty<li class="list-none text-navy-500">No agenda yet.</li>@endforelse</ol>
            </x-admin::panel>

            <x-admin::panel title="Minutes" :description="$meeting->minutes_at ? 'Saved '.dhaka_time($meeting->minutes_at) : null">
                @can('meetings.manage')
                    <form method="POST" action="{{ route('admin.meetings.minutes', $meeting) }}" class="space-y-3">@csrf @method('PUT')
                        <textarea name="minutes" rows="8" maxlength="20000" class="field-control mt-0 text-sm" aria-label="Minutes" placeholder="Decisions, discussion, attendance…">{{ $meeting->minutes }}</textarea>
                        <x-button variant="dark" size="xs">Save minutes</x-button>
                    </form>
                @else
                    <p class="text-sm whitespace-pre-line text-navy-800">{{ $meeting->minutes ?: 'Minutes will appear here after the meeting.' }}</p>
                @endcan
            </x-admin::panel>

            <x-admin::panel title="Action items" description="Turn an item into a task on one of your boards with one click.">
                <ul class="space-y-3" role="list">
                    @forelse($meeting->actions as $act)
                        <li class="flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                            <span><b>{{ $act->title }}</b> <span class="text-xs text-navy-500">{{ $act->assignee?->name }}@if($act->due_date) · due {{ $act->due_date->format('j M') }}@endif</span></span>
                            @if($act->task_id)<x-admin::badge tone="green">Task created</x-admin::badge>
                            @else @can('meetings.manage')
                                <form method="POST" action="{{ route('admin.meetings.actions.task', $act) }}" class="flex gap-2">@csrf
                                    <select name="board_id" class="field-control mt-0 py-1.5 text-sm" aria-label="Board">@foreach($boards as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>
                                    <x-button variant="dark" size="xs">Make task</x-button>
                                </form>
                            @endcan @endif
                        </li>
                    @empty
                        <li class="text-sm text-navy-500">No action items yet.</li>
                    @endforelse
                </ul>
                @can('meetings.manage')
                    <form method="POST" action="{{ route('admin.meetings.actions.store', $meeting) }}" class="mt-4 grid gap-2 border-t border-navy-100 pt-4 sm:grid-cols-4">@csrf
                        <input name="title" required maxlength="255" placeholder="Action item" class="field-control mt-0 py-1.5 text-sm sm:col-span-2" aria-label="Action item">
                        <select name="assignee_id" class="field-control mt-0 py-1.5 text-sm" aria-label="Owner"><option value="">Owner…</option>@foreach($meeting->invitees as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
                        <input type="date" name="due_date" class="field-control mt-0 py-1.5 text-sm" aria-label="Due date">
                        <div class="sm:col-span-4"><x-button variant="outline" size="xs">Add action item</x-button></div>
                    </form>
                @endcan
            </x-admin::panel>
        </div>

        <div class="space-y-6">
            @if($isInvited)
                <x-admin::panel title="Will you attend?">
                    <form method="POST" action="{{ route('admin.meetings.rsvp', $meeting) }}" class="flex flex-wrap gap-2">@csrf
                        @foreach(['yes' => 'Yes', 'maybe' => 'Maybe', 'no' => 'No'] as $v => $l)
                            <button name="rsvp" value="{{ $v }}" @class(['rounded-full px-4 py-1.5 text-sm font-semibold ring-1', 'bg-navy-900 text-white ring-navy-900' => $mine === $v, 'ring-navy-200 hover:bg-navy-50' => $mine !== $v])>{{ $l }}</button>
                        @endforeach
                    </form>
                </x-admin::panel>
            @endif
            <x-admin::panel title="Invitees" :padding="false">
                <ul class="divide-y divide-navy-100 text-sm" role="list">
                    @foreach($meeting->invitees as $i)
                        <li class="flex items-center justify-between px-5 py-2.5"><span>{{ $i->name }}</span>
                            <x-admin::badge :tone="['yes' => 'green', 'no' => 'red', 'maybe' => 'amber'][$i->pivot->rsvp] ?? 'slate'">{{ $i->pivot->rsvp ?? 'no reply' }}</x-admin::badge></li>
                    @endforeach
                </ul>
            </x-admin::panel>
            <x-admin::panel title="Documents">
                <ul class="space-y-1 text-sm" role="list">@foreach($documents as $d)<li><a class="text-river-700 underline" href="{{ route('admin.documents.show', $d) }}">{{ $d->title }}</a></li>@endforeach</ul>
                @if($library->isNotEmpty())
                    <form method="POST" action="{{ route('admin.meetings.documents.link', $meeting) }}" class="mt-3 flex gap-2">@csrf
                        <select name="document_id" class="field-control mt-0 py-1.5 text-sm" aria-label="Document">@foreach($library as $d)<option value="{{ $d->id }}">{{ $d->title }}</option>@endforeach</select>
                        <x-button variant="outline" size="xs">Link</x-button>
                    </form>
                @endif
            </x-admin::panel>
            @can('meetings.manage')
                <form method="POST" action="{{ route('admin.meetings.destroy', $meeting) }}" data-confirm="Delete this meeting?">@csrf @method('DELETE')<button class="text-xs text-red-700">Delete meeting</button></form>
            @endcan
        </div>
    </div>
</x-admin::layout>
