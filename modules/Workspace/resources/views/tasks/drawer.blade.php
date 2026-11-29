@php
    $me = auth()->user();
    $doneItems = $task->checklist->where('is_done', true)->count();
    $allItems = $task->checklist->count();
    $col = $board->columns->firstWhere('id', $task->column_id);
    $prioIcon = ['low' => 'text-slate-400', 'normal' => 'text-sky-500', 'high' => 'text-amber-500', 'urgent' => 'text-red-600'];
    $linkedDocs = \Modules\Workspace\Models\Document::query()->visibleTo($me)->whereIn('id', \Modules\Workspace\Models\DocumentLink::query()->where('linkable_type', 'task')->where('linkable_id', $task->id)->pluck('document_id'))->get();
@endphp
{{-- Task detail, Jira-style: main column + properties side panel. One form holds the editable fields. --}}
<div data-task-id="{{ $task->id }}" class="text-slate-800">
    <form id="task-form-{{ $task->id }}" method="POST" action="{{ route('admin.tasks.update', $task) }}">@csrf @method('PUT')</form>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="rounded-md bg-slate-100 px-2 py-1 font-mono font-semibold text-slate-600">DLT-{{ $task->id }}</span>
        <span class="text-slate-400">in</span>
        <span class="font-medium text-slate-600">{{ $board->name }}</span>
        @if($col?->is_done)<span class="rounded-full bg-green-50 px-2 py-0.5 font-semibold text-green-700">✓ Done</span>@endif
        @if($task->isOverdue())<span class="rounded-full bg-red-50 px-2 py-0.5 font-semibold text-red-700">Overdue</span>@endif
    </div>
    <input form="task-form-{{ $task->id }}" name="title" value="{{ $task->title }}" required maxlength="255" aria-label="Title"
           class="mt-2 w-full rounded-lg border border-transparent px-2 py-1 -ml-2 text-2xl font-bold text-slate-900 outline-none hover:border-slate-200 focus:border-slate-300">

    <div class="mt-4 grid gap-8 lg:grid-cols-[minmax(0,1fr)_16rem]">
        {{-- Main column --}}
        <div class="min-w-0 space-y-7">
            <section>
                <h3 class="mb-2 text-sm font-semibold text-slate-900">Description</h3>
                <textarea form="task-form-{{ $task->id }}" name="description" rows="5" placeholder="Add a description…"
                          class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm leading-relaxed outline-none focus:border-slate-400">{{ $task->description }}</textarea>
                <div class="mt-2 flex items-center gap-2">
                    <button form="task-form-{{ $task->id }}" class="rounded-lg bg-navy-900 px-4 py-2 text-xs font-semibold text-white hover:bg-navy-800">Save changes</button>
                    <span class="text-xs text-slate-400">Saves title, description, notes and the properties on the right.</span>
                </div>
            </section>

            <section>
                <div class="mb-2 flex items-center gap-3">
                    <h3 class="text-sm font-semibold text-slate-900">Sub-tasks</h3>
                    @if($allItems)
                        <div class="h-1.5 w-28 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $doneItems === $allItems ? 'bg-green-500' : 'bg-sky-500' }}" style="width: {{ round($doneItems / $allItems * 100) }}%"></div></div>
                        <span class="text-xs font-medium text-slate-500">{{ $doneItems }}/{{ $allItems }}</span>
                    @endif
                </div>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200" role="list">
                    @foreach($task->checklist as $item)
                        <li class="group flex items-center gap-2 px-3 py-2 text-sm">
                            <form method="POST" action="{{ route('admin.tasks.checklist.toggle', $item) }}" class="flex-1">@csrf
                                <button class="flex w-full items-center gap-2.5 text-left">
                                    <span @class(['grid size-[1.1rem] shrink-0 place-items-center rounded-md border text-[0.65rem]', 'border-green-600 bg-green-600 text-white' => $item->is_done, 'border-slate-300' => ! $item->is_done])>@if($item->is_done)✓@endif</span>
                                    <span @class(['text-slate-400 line-through' => $item->is_done])>{{ $item->title }}</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.tasks.checklist.destroy', $item) }}">@csrf @method('DELETE')<button class="text-slate-300 opacity-0 hover:text-red-600 group-hover:opacity-100" aria-label="Remove sub-task">✕</button></form>
                        </li>
                    @endforeach
                    <li>
                        <form method="POST" action="{{ route('admin.tasks.checklist.store', $task) }}" class="flex items-center gap-2 px-3 py-1.5">@csrf
                            <span class="text-slate-400">+</span>
                            <input name="title" required maxlength="255" placeholder="Add a sub-task and press Enter" class="min-w-0 flex-1 bg-transparent py-1 text-sm outline-none" aria-label="Sub-task">
                        </form>
                    </li>
                </ul>
            </section>

            <section>
                <h3 class="mb-2 text-sm font-semibold text-slate-900">Attachments <span class="font-normal text-slate-400">{{ $task->attachments->count() ?: '' }}</span></h3>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach($task->attachments as $a)
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-[0.6rem] font-bold uppercase text-slate-500">{{ Str::limit(pathinfo($a->name, PATHINFO_EXTENSION), 4, '') }}</span>
                            <a class="min-w-0 flex-1 truncate font-medium text-slate-800 hover:underline" href="{{ route('admin.tasks.attachments.show', $a) }}">{{ $a->name }}</a>
                            @if($a->user_id === $me->id || $me->can('manage', $board))<form method="POST" action="{{ route('admin.tasks.attachments.destroy', $a) }}">@csrf @method('DELETE')<button class="text-slate-300 hover:text-red-600" aria-label="Remove file">✕</button></form>@endif
                        </div>
                    @endforeach
                    <form method="POST" action="{{ route('admin.tasks.attachments.store', $task) }}" enctype="multipart/form-data">@csrf
                        <label class="flex h-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-500 hover:border-slate-400 hover:text-slate-800">
                            <span>+ Attach a file</span>
                            <input type="file" name="file" required class="sr-only">
                        </label>
                    </form>
                </div>
                @if($me->can('documents.use'))
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        @foreach($linkedDocs as $d)<a class="rounded-lg bg-sky-50 px-2.5 py-1 font-medium text-sky-800 hover:underline" href="{{ route('admin.documents.show', $d) }}">📄 {{ $d->title }}</a>@endforeach
                        @php($docs = \Modules\Workspace\Models\Document::query()->visibleTo($me)->orderBy('title')->get())
                        @if($docs->isNotEmpty())
                            <form method="POST" action="{{ route('admin.documents.tasks.link', $task) }}" class="flex gap-1.5">@csrf
                                <select name="document_id" class="rounded-lg border border-slate-200 px-2 py-1 text-xs" aria-label="Library document">@foreach($docs as $d)<option value="{{ $d->id }}">{{ $d->title }}</option>@endforeach</select>
                                <button class="rounded-lg border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50">Link doc</button>
                            </form>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Comments / Activity tabs --}}
            <section data-tabs>
                <div class="flex gap-5 border-b border-slate-200 text-sm font-semibold" role="tablist">
                    <button type="button" role="tab" data-tab="comments" aria-selected="true" class="-mb-px border-b-2 border-transparent pb-2 text-slate-500 aria-selected:border-navy-900 aria-selected:text-slate-900">Comments <span class="font-normal text-slate-400">{{ $task->comments->count() ?: '' }}</span></button>
                    <button type="button" role="tab" data-tab="activity" aria-selected="false" class="-mb-px border-b-2 border-transparent pb-2 text-slate-500 aria-selected:border-navy-900 aria-selected:text-slate-900">Activity</button>
                </div>
                <div data-panel="comments" class="pt-4">
                    <form method="POST" action="{{ route('admin.tasks.comments.store', $task) }}" class="flex gap-3">@csrf
                        <x-avatar :name="$me->name" size="size-8" class="shrink-0 rounded-full text-[0.6rem]" />
                        <div class="flex-1">
                            <textarea name="body" data-mentions="{{ json_encode(\Modules\Workspace\Services\Mentions::options($members, $me)) }}" required rows="2" maxlength="4000"
                                      class="w-full rounded-xl border border-slate-200 p-2.5 text-sm outline-none focus:border-slate-400" placeholder="Add a comment… type &#64; to mention someone" aria-label="Comment"></textarea>
                            <button class="mt-1.5 rounded-lg bg-navy-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-navy-800">Comment</button>
                        </div>
                    </form>
                    <ul class="mt-5 space-y-4" role="list">
                        @foreach($task->comments->sortByDesc('id') as $c)
                            <li class="flex gap-3">
                                <x-avatar :name="(string) $c->user?->name" size="size-8" class="shrink-0 rounded-full text-[0.6rem]" />
                                <div class="min-w-0">
                                    <p class="text-xs text-slate-500"><span class="font-semibold text-slate-900">{{ $c->user?->name }}</span> · {{ $c->created_at->diffForHumans() }}</p>
                                    <div class="mt-1 whitespace-pre-line rounded-xl rounded-tl-sm bg-slate-100 px-3 py-2 text-sm">{!! \Modules\Workspace\Services\Mentions::render($c->body, $members) !!}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div data-panel="activity" class="hidden pt-4">
                    <ol class="relative space-y-3 border-l border-slate-200 pl-4 text-xs text-slate-600" role="list">
                        @forelse($task->activities->take(30) as $a)
                            <li class="relative"><span class="absolute -left-[1.3rem] top-1 size-2 rounded-full bg-slate-300"></span><span class="font-semibold text-slate-800">{{ $a->user?->name ?? 'System' }}</span> {{ $a->description }} <span class="text-slate-400">· {{ $a->created_at?->diffForHumans() }}</span></li>
                        @empty
                            <li class="text-slate-400">No activity yet.</li>
                        @endforelse
                    </ol>
                </div>
            </section>
        </div>

        {{-- Properties --}}
        <aside class="space-y-4 lg:border-l lg:border-slate-200 lg:pl-6">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Properties</h3>
            <label class="block text-xs font-medium text-slate-500">Status
                <select form="task-form-{{ $task->id }}" name="column_id" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm font-semibold text-slate-800">@foreach($board->columns as $c)<option value="{{ $c->id }}" @selected($c->id === $task->column_id)>{{ $c->name }}</option>@endforeach</select></label>
            <label class="block text-xs font-medium text-slate-500">Priority
                <span class="relative mt-1 block">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 size-4 -translate-y-1/2 {{ $prioIcon[$task->priority] ?? 'text-slate-400' }}" viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="14" width="4" height="7" rx="1"/><rect x="10" y="9" width="4" height="12" rx="1" @if(in_array($task->priority, ['low'])) opacity=".3" @endif/><rect x="17" y="4" width="4" height="17" rx="1" @if(in_array($task->priority, ['low', 'normal'])) opacity=".3" @endif/></svg>
                    <select form="task-form-{{ $task->id }}" name="priority" class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-8 pr-2.5 text-sm text-slate-800">@foreach(\Modules\Workspace\Models\Task::PRIORITIES as $k => $l)<option value="{{ $k }}" @selected($k === $task->priority)>{{ $l }}</option>@endforeach</select>
                </span></label>
            <label class="block text-xs font-medium text-slate-500">Due date
                <input form="task-form-{{ $task->id }}" type="date" name="due_date" value="{{ $task->due_date?->format('Y-m-d') }}" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-800"></label>
            <fieldset>
                <legend class="text-xs font-medium text-slate-500">Assignees</legend>
                <div class="mt-1 space-y-1">
                    @foreach($members as $m)
                        <label class="flex cursor-pointer items-center gap-2 rounded-lg px-1.5 py-1 text-sm hover:bg-slate-50 has-[:checked]:bg-sky-50">
                            <input form="task-form-{{ $task->id }}" type="checkbox" name="assignees[]" value="{{ $m->id }}" @checked($task->assignees->contains($m)) class="size-4 accent-sky-600">
                            <x-avatar :name="$m->name" size="size-6" class="rounded-full text-[0.5rem]" /> <span class="truncate">{{ $m->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="block text-xs font-medium text-slate-500">Labels
                <input form="task-form-{{ $task->id }}" name="labels" value="{{ implode(', ', $task->labels ?? []) }}" placeholder="e.g. finance, urgent" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-800"></label>
            <label class="block text-xs font-medium text-slate-500">Private notes <span class="font-normal text-slate-400">(only you see these)</span>
                <textarea form="task-form-{{ $task->id }}" name="notes" rows="3" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-800">{{ $task->notes }}</textarea></label>
            <button form="task-form-{{ $task->id }}" class="w-full rounded-lg bg-navy-900 py-2 text-xs font-semibold text-white hover:bg-navy-800">Save changes</button>
            <dl class="space-y-1.5 border-t border-slate-200 pt-4 text-xs">
                <div class="flex justify-between gap-2"><dt class="text-slate-400">Created by</dt><dd class="text-right font-medium text-slate-700">{{ $task->creator?->name ?? '—' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-400">Created</dt><dd class="text-slate-700">{{ $task->created_at?->timezone('Asia/Dhaka')->format('j M Y, g:i a') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-400">Updated</dt><dd class="text-slate-700">{{ $task->updated_at?->diffForHumans() }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}" data-confirm="Delete this task?">@csrf @method('DELETE')<button class="text-xs font-medium text-red-600 hover:underline">Delete task</button></form>
        </aside>
    </div>
</div>
