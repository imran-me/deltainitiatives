{{--
    <x-ui.folder :title="$item" :number="$loop->iteration" :total="$loop->count" />
    One list item drawn as a document folder: a brand-green back with a tab ("01 / 04"), three paper
    pages and a frosted front pocket that carries the title. Use inside
    <ol class="folders" role="list" data-folders> (resources/js/app.js, initFolders).
    Closed, the tops of the pages show above the pocket and the rest is blurred behind it. Open
    (pointing at it with a mouse; tapping it; or Enter on its title), the pocket tips forward and
    the pages rise and fan out above the folder, each a readable card: drawing, title, meta line
    and format tag. What is on the pages comes from Modules\Core\Support\FolderSketch: the title
    picks a set ("Data migration" → migration plan, data cleanup, record check), and each page's
    drawing is one of <x-ui.folder-sketch>.
    The pages are a real list, so screen readers get them whether the folder looks open or not.
--}}
@props(['title', 'number' => 1, 'total' => null])
@php
    $n = max(1, (int) $number);
    $pages = \Modules\Core\Support\FolderSketch::pages(\Modules\Core\Support\FolderSketch::for((string) $title, $n));
    $pad = fn ($v) => str_pad((string) $v, 2, '0', STR_PAD_LEFT);
    $label = $pad($n).($total ? ' / '.$pad($total) : '');
    $listId = 'folder-pages-'.$n.'-'.substr(md5((string) $title), 0, 6);
    $places = ['left', 'center', 'right'];
@endphp
<li {{ $attributes->merge(['class' => 'folder']) }} data-folder>
    <div class="folder-body">
        <span class="folder-tab" aria-hidden="true" lang="en">{{ $label }}</span>

        <ul class="folder-pages" id="{{ $listId }}" role="list" lang="en">
            @foreach($pages as $i => $page)
                <li class="folder-page folder-page-{{ $places[$i] ?? 'center' }}">
                    <svg class="folder-page-art" viewBox="0 0 120 56" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <x-ui.folder-sketch :name="$page['art']" />
                    </svg>
                    <p class="folder-page-title">{{ $page['title'] }}</p>
                    <p class="folder-page-meta">{{ $page['meta'] }}</p>
                    <span class="folder-page-lines" aria-hidden="true"></span>
                    <span class="folder-page-tag" @if(preg_match('/\p{Bengali}/u', $page['tag'])) lang="bn" @endif>{{ $page['tag'] }}</span>
                </li>
            @endforeach
        </ul>

        <div class="folder-pocket">
            <button type="button" class="folder-title" aria-expanded="false" aria-controls="{{ $listId }}" data-folder-toggle>{{ $title }}</button>
        </div>
    </div>
</li>
