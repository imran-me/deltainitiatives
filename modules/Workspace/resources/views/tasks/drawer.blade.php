@php($me = auth()->user())
<div data-task-id="{{ $task->id }}">
    <form method="POST" action="{{ route('admin.tasks.update', $task) }}" class="space-y-4">
        @csrf @method('PUT')
        <x-form.input name="title" label="Title" :value="$task->title" required />
        <div class="grid gap-4 sm:grid-cols-3">
            <label class="block text-sm font-medium text-navy-800">Column
                <select name="column_id" class="field-control py-2 text-sm">@foreach($board->columns as $c)<option value="{{ $c->id }}" @selected($c->id === $task->column_id)>{{ $c->name }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium text-navy-800">Priority
                <select name="priority" class="field-control py-2 text-sm">@foreach(\Modules\Workspace\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($k === $task->priority)>{{ $l }}</option>@endforeach</select></label>
            <label class="block text-sm font-medium text-navy-800">Due date
                <input type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}" class="field-control py-2 text-sm"></label>
        </div>
        <fieldset>
            <legend class="text-sm font-medium text-navy-800">Assignees</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach($members as $m)
                    <label class="flex items-center gap-1.5 rounded-full px-3 py-1 text-sm ring-1 ring-navy-200 has-[:checked]:bg-river-50 has-[:checked]:ring-river-500">
                        <input type="checkbox" name="assignees[]" value="{{ $m->id }}" @checked($task->assignees->contains($m)) class="accent-river-600"> {{ $m->name }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <x-form.input name="labels" label="Labels (comma separated)" :value="implode(', ', $task->labels ?? [])" />
        <x-form.textarea name="description" label="Description" rows="4" :value="$task->description" />
        <x-form.textarea name="notes" label="Private notes" rows="3" :value="$task->notes" />
        <div class="flex items-center justify-between">
            <x-button variant="dark" size="sm">Save task</x-button>
        </div>
    </form>
    <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" class="mt-2" data-confirm="Delete this task?">@csrf @method('DELETE')<button class="text-xs text-red-700">Delete task</button></form>

    <h3 class="mt-8 text-sm font-semibold text-navy-900">Checklist</h3>
    <ul class="mt-2 space-y-1" role="list">
        @foreach($task->checklist as $item)
            <li class="flex items-center justify-between gap-2 text-sm">
                <form method="POST" action="{{ route('admin.tasks.checklist.toggle', $item) }}">@csrf<button class="flex items-center gap-2 text-left"><span @class(['inline-flex size-4 items-center justify-center rounded border', 'bg-river-600 border-river-600 text-white' => $item->is_done])>@if($item->is_done)&#10003;@endif</span><span @class(['line-through text-navy-400' => $item->is_done])>{{ $item->title }}</span></button></form>
                <form method="POST" action="{{ route('admin.tasks.checklist.destroy', $item) }}">@csrf @method('DELETE')<button class="text-xs text-navy-400" aria-label="Remove item">&times;</button></form>
            </li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.tasks.checklist.store', $task) }}" class="mt-2 flex gap-2">@csrf
        <input name="title" required maxlength="255" placeholder="Add checklist item" class="field-control mt-0 flex-1 py-1.5 text-sm" aria-label="Checklist item"><x-button variant="outline" size="xs">Add</x-button>
    </form>

    <h3 class="mt-8 text-sm font-semibold text-navy-900">Attachments</h3>
    <ul class="mt-2 space-y-1 text-sm" role="list">
        @foreach($task->attachments as $a)
            <li class="flex items-center justify-between"><a class="text-river-700 underline" href="{{ route('admin.tasks.attachments.show', $a) }}">{{ $a->name }}</a>
                @if($a->user_id === $me->id || $me->can('manage', $board))<form method="POST" action="{{ route('admin.tasks.attachments.destroy', $a) }}">@csrf @method('DELETE')<button class="text-xs text-red-700">Remove</button></form>@endif</li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.tasks.attachments.store', $task) }}" enctype="multipart/form-data" class="mt-2 flex items-center gap-2">@csrf
        <input type="file" name="file" required class="text-xs" aria-label="File"><x-button variant="outline" size="xs">Upload</x-button>
    </form>

    @php($linkedDocs = \Modules\Workspace\Models\Document::query()->visibleTo($me)->whereIn('id', \Modules\Workspace\Models\DocumentLink::query()->where('linkable_type', 'task')->where('linkable_id', $task->id)->pluck('document_id'))->get())
    @if($me->can('documents.use'))
        <h3 class="mt-8 text-sm font-semibold text-navy-900">Library documents</h3>
        <ul class="mt-2 space-y-1 text-sm" role="list">@foreach($linkedDocs as $d)<li><a class="text-river-700 underline" href="{{ route('admin.documents.show', $d) }}">{{ $d->title }}</a></li>@endforeach</ul>
        <form method="POST" action="{{ route('admin.documents.tasks.link', $task) }}" class="mt-2 flex gap-2">@csrf
            <select name="document_id" class="field-control mt-0 py-1.5 text-sm" aria-label="Document">@foreach(\Modules\Workspace\Models\Document::query()->visibleTo($me)->orderBy('title')->get() as $d)<option value="{{ $d->id }}">{{ $d->title }}</option>@endforeach</select>
            <x-button variant="outline" size="xs">Link</x-button>
        </form>
    @endif

    <h3 class="mt-8 text-sm font-semibold text-navy-900">Conversation</h3>
    <ul class="mt-2 space-y-3" role="list">
        @foreach($task->comments as $c)
            <li class="rounded-xl bg-navy-50/70 px-3 py-2 text-sm"><p class="text-xs text-navy-500"><span class="font-semibold text-navy-900">{{ $c->user?->name }}</span> · {{ $c->created_at->diffForHumans() }}</p>
                <p class="mt-0.5">{!! \Modules\Workspace\Services\Mentions::render($c->body, $members) !!}</p></li>
        @endforeach
    </ul>
    <form method="POST" action="{{ route('admin.tasks.comments.store', $task) }}" class="mt-3 space-y-2">@csrf
        <textarea name="body" data-mentions="{{ json_encode(\Modules\Workspace\Services\Mentions::options($members, $me)) }}" required rows="2" maxlength="4000" class="field-control mt-0 text-sm" placeholder="Comment… type @@Name to mention a board member" aria-label="Comment"></textarea>
        <p class="text-xs text-navy-500">Type @@ to pick a board member.</p>
        <x-button variant="dark" size="xs">Comment</x-button>
    </form>

    <h3 class="mt-8 text-sm font-semibold text-navy-900">Activity</h3>
    <ul class="mt-2 space-y-1 text-xs text-navy-500" role="list">
        @foreach($task->activities->take(15) as $a)<li>{{ $a->user?->name ?? 'System' }}: {{ $a->description }} · {{ $a->created_at?->diffForHumans() }}</li>@endforeach
    </ul>
</div>
