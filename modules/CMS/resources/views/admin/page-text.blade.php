<x-admin::layout title="Page text">
    <x-admin::page-header title="Page text" description="Every wording, page title, meta description and image on the public site (English and Bangla). Change a line here and it changes everywhere it appears; reset to bring back the original.">
        <form method="POST" action="{{ route('admin.page-text.scan') }}">@csrf <x-button variant="dark" size="sm" icon-left="refresh-cw">Scan all pages</x-button></form>
    </x-admin::page-header>

    <p class="mb-4 text-sm text-navy-600">{{ $total }} texts found, {{ $edited }} edited. New pages and wording appear here automatically the first time they are visited, or press “Scan all pages”.</p>

    <x-admin::panel :padding="false">
        <x-admin::filters :action="route('admin.page-text.index')" placeholder="Search wording…">
            <label class="sm:w-44"><span class="sr-only">Type</span>
                <select name="kind" class="field-control mt-0 py-2 text-sm" data-autosubmit>
                    <option value="">All types</option>
                    @foreach(\Modules\CMS\Models\TextOverride::KINDS as $k => $label)<option value="{{ $k }}" @selected(request('kind') === $k)>{{ $label }}</option>@endforeach
                </select></label>
            <label class="sm:w-52"><span class="sr-only">Page</span>
                <select name="page" class="field-control mt-0 py-2 text-sm" data-autosubmit>
                    <option value="">All pages</option>
                    @foreach($pages as $p)<option value="{{ $p }}" @selected(request('page') === $p)>{{ $p }}</option>@endforeach
                </select></label>
            <label class="sm:w-32"><span class="sr-only">Language</span>
                <select name="locale" class="field-control mt-0 py-2 text-sm" data-autosubmit>
                    <option value="">EN + BN</option><option value="en" @selected(request('locale') === 'en')>English</option><option value="bn" @selected(request('locale') === 'bn')>বাংলা</option>
                </select></label>
            <label class="sm:w-36"><span class="sr-only">Status</span>
                <select name="status" class="field-control mt-0 py-2 text-sm" data-autosubmit>
                    <option value="">All</option><option value="edited" @selected(request('status') === 'edited')>Edited only</option>
                </select></label>
        </x-admin::filters>

        <ul class="divide-y divide-navy-100" role="list">
            @forelse($rows as $row)
                <li class="px-5 py-4">
                    <div class="mb-2 flex flex-wrap items-center gap-2 text-xs text-navy-500">
                        <x-admin::badge :tone="in_array($row->kind, ['title', 'description']) ? 'violet' : ($row->kind === 'image' ? 'blue' : 'slate')">{{ \Modules\CMS\Models\TextOverride::KINDS[$row->kind] ?? $row->kind }}</x-admin::badge>
                        <span>{{ $row->page }}</span><span>· {{ strtoupper($row->locale) }}</span>
                        @if($row->replacement)<x-admin::badge tone="green">Edited</x-admin::badge>@endif
                    </div>
                    <p class="mb-2 text-sm text-navy-500 break-words">{{ \Illuminate\Support\Str::limit($row->original, 300) }}</p>
                    <form method="POST" action="{{ route('admin.page-text.update', $row) }}" @if($row->isImage()) enctype="multipart/form-data" @endif class="flex flex-col gap-2 sm:flex-row sm:items-start">
                        @csrf @method('PUT')
                        @if($row->isImage())
                            <input name="replacement" value="{{ $row->replacement }}" placeholder="Image address, or upload a file →" class="field-control mt-0 min-w-0 flex-1 py-2 text-sm" aria-label="Image address">
                            <input type="file" name="image" accept="image/*" class="text-xs" aria-label="Upload image">
                        @else
                            <textarea name="replacement" rows="{{ min(6, max(1, (int) ceil(mb_strlen($row->original) / 90))) }}" placeholder="Type new wording (leave empty to keep the original)" class="field-control mt-0 min-w-0 flex-1 py-2 text-sm" aria-label="New wording">{{ $row->replacement }}</textarea>
                        @endif
                        <x-button variant="dark" size="xs">Save</x-button>
                    </form>
                    @if($row->replacement)
                        <form method="POST" action="{{ route('admin.page-text.reset', $row) }}" class="mt-1">@csrf @method('DELETE')<button class="text-xs text-navy-500 underline">Reset to original</button></form>
                    @endif
                </li>
            @empty
                <li class="px-6 py-10 text-center text-sm text-navy-500">Nothing here yet. Press “Scan all pages”.</li>
            @endforelse
        </ul>
        @if($rows->hasPages())<div class="border-t border-navy-100 px-4 py-3">{{ $rows->links('core::pagination') }}</div>@endif
    </x-admin::panel>
</x-admin::layout>
