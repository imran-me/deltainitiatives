<x-admin::layout :title="$document->title">
    <x-admin::page-header :title="$document->title" :description="\Modules\Workspace\Models\Document::VISIBILITY[$document->visibility].($document->folder ? ' · in '.$document->folder->name : '')" :back="route('admin.documents.index', $document->folder_id ? ['folder' => $document->folder_id] : [])" back-label="Library" />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if($document->description)<x-admin::panel><p class="text-sm whitespace-pre-line">{{ $document->description }}</p></x-admin::panel>@endif
            <x-admin::panel title="Versions" :padding="false">
                <ul class="divide-y divide-navy-100 text-sm" role="list">
                    @foreach($document->versions as $v)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3"><span><b>Version {{ $v->version }}</b> · {{ $v->name }} <span class="text-xs text-navy-400">{{ $v->uploader?->name }}, {{ $v->created_at->diffForHumans() }}@if($v->note) · {{ $v->note }}@endif</span></span>
                            <a class="text-river-700 underline" href="{{ route('admin.documents.download', $v) }}">Download</a></li>
                    @endforeach
                </ul>
            </x-admin::panel>
            @if($canEdit)
                <x-admin::panel title="Upload a new version">
                    <form method="POST" action="{{ route('admin.documents.versions.store', $document) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">@csrf
                        <input type="file" name="file" required class="text-xs" aria-label="File"><input name="note" maxlength="255" placeholder="What changed?" class="field-control mt-0 min-w-0 flex-1 py-1.5 text-sm" aria-label="Note"><x-button variant="dark" size="xs">Upload</x-button>
                    </form>
                </x-admin::panel>
            @endif
        </div>
        <div class="space-y-6">
            <x-admin::panel title="Linked from">
                <ul class="space-y-1 text-sm" role="list">
                    @foreach($meetings as $m)<li>Meeting: <a class="text-river-700 underline" href="{{ route('admin.meetings.show', $m) }}">{{ $m->title }}</a></li>@endforeach
                    @foreach($tasks as $t)<li>Task: <a class="text-river-700 underline" href="{{ route('admin.boards.show', [$t->board_id, 'task' => $t->id]) }}">{{ $t->title }}</a></li>@endforeach
                    @if($meetings->isEmpty() && $tasks->isEmpty())<li class="text-navy-500">Not linked anywhere yet. Link it from a task or meeting.</li>@endif
                </ul>
            </x-admin::panel>
            @if($canEdit)
                <x-admin::panel title="Details and access">
                    <form method="POST" action="{{ route('admin.documents.update', $document) }}" class="space-y-3">@csrf @method('PUT')
                        <x-form.input name="title" label="Title" :value="$document->title" required />
                        <x-form.textarea name="description" label="Description" rows="2" :value="$document->description" />
                        <label class="block text-sm font-medium text-navy-800">Folder<select name="folder_id" class="field-control py-2 text-sm"><option value="">No folder</option>@foreach($allFolders as $f)<option value="{{ $f->id }}" @selected($document->folder_id === $f->id)>{{ $f->name }}</option>@endforeach</select></label>
                        <label class="block text-sm font-medium text-navy-800">Who can see it
                            <select name="visibility" class="field-control py-2 text-sm">@foreach(\Modules\Workspace\Models\Document::VISIBILITY as $k => $l)@continue($k === 'board' && ! auth()->user()->can('documents.manage'))<option value="{{ $k }}" @selected($document->visibility === $k)>{{ $l }}</option>@endforeach</select></label>
                        <div class="flex flex-wrap gap-2">@foreach($people as $p)<label class="flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs ring-1 ring-navy-200 has-[:checked]:bg-river-50"><input type="checkbox" name="viewers[]" value="{{ $p->id }}" @checked($document->viewers->contains($p))> {{ $p->name }}</label>@endforeach</div>
                        <x-button variant="dark" size="xs">Save</x-button>
                    </form>
                </x-admin::panel>
            @endif
        </div>
    </div>
</x-admin::layout>
