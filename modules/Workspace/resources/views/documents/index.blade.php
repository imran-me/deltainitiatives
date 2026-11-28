<x-admin::layout title="Documents">
    @php($me = auth()->user())
    <x-admin::page-header title="Document library" description="Shared files with versions. Each document says who can see it.">
        @if($folder)<x-button variant="outline" size="sm" :href="route('admin.documents.index', $folder->parent_id ? ['folder' => $folder->parent_id] : [])">Up one level</x-button>@endif
    </x-admin::page-header>

    <form method="GET" action="{{ route('admin.documents.index') }}" class="mb-4 flex max-w-md gap-2" role="search">
        <input name="q" value="{{ request('q') }}" class="field-control mt-0 flex-1 py-2 text-sm" placeholder="Search documents" aria-label="Search documents"><x-button variant="outline" size="sm">Search</x-button>
    </form>

    <x-admin::panel :title="$folder ? $folder->name : 'All folders'" :padding="false">
        <ul class="divide-y divide-navy-100" role="list">
            @foreach($folders as $f)<li><a class="flex items-center gap-2 px-5 py-3 text-sm font-medium hover:bg-navy-50/60" href="{{ route('admin.documents.index', ['folder' => $f->id]) }}"><x-icon name="archive" class="size-4 text-navy-400" /> {{ $f->name }}</a></li>@endforeach
            @forelse($documents as $d)
                <li><a class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm hover:bg-navy-50/60" href="{{ route('admin.documents.show', $d) }}">
                    <span><b>{{ $d->title }}</b> <span class="text-xs text-navy-400">v{{ $d->versions->first()?->version }}@if($d->folder) · {{ $d->folder->name }}@endif</span></span>
                    <x-admin::badge :tone="$d->visibility === 'everyone' ? 'slate' : 'amber'">{{ \Modules\Workspace\Models\Document::VISIBILITY[$d->visibility] }}</x-admin::badge></a></li>
            @empty
                @if($folders->isEmpty())<li class="px-5 py-8 text-center text-sm text-navy-500">No documents here yet.</li>@endif
            @endforelse
        </ul>
    </x-admin::panel>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-admin::panel title="Upload a document">
            <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <x-form.input name="title" label="Title" required />
                <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                <label class="block text-sm font-medium text-navy-800">Who can see it
                    <select name="visibility" class="field-control py-2 text-sm">@foreach(\Modules\Workspace\Models\Document::VISIBILITY as $k => $l)@continue($k === 'board' && ! $me->can('documents.manage'))<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                <fieldset><legend class="text-xs text-navy-500">If “Chosen people”:</legend><div class="mt-1 flex flex-wrap gap-2">@foreach($people as $p)<label class="flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs ring-1 ring-navy-200 has-[:checked]:bg-river-50"><input type="checkbox" name="viewers[]" value="{{ $p->id }}"> {{ $p->name }}</label>@endforeach</div></fieldset>
                <input type="file" name="file" required class="text-xs" aria-label="File">
                <x-button variant="dark" size="sm" icon-left="upload">Upload</x-button>
            </form>
        </x-admin::panel>
        @can('documents.manage')
            <x-admin::panel title="New folder">
                <form method="POST" action="{{ route('admin.documents.folders.store') }}" class="flex gap-2">@csrf
                    <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
                    <input name="name" required maxlength="120" class="field-control mt-0 flex-1 py-2 text-sm" placeholder="Folder name" aria-label="Folder name"><x-button variant="outline" size="sm">Create</x-button>
                </form>
            </x-admin::panel>
        @endcan
    </div>
</x-admin::layout>
