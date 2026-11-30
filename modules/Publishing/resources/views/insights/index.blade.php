{{-- /insights (WP7 restyle). Demo/sample articles are never shown. --}}
@php
    $realArticles = $articles->getCollection()->reject(fn ($a) => (bool) $a->is_demo)->values();
    $filtered = $q !== '' || $category !== '' || $tag !== '';
@endphp
<x-layouts.public title="Insights" description="Short, plain write-ups from Delta Initiatives on the problems we see and what we learned trying to solve them.">
    <x-ui.page-hero eyebrow="Insights" title="What we learned" lead="Short, plain write-ups on the problems we see and what we learned trying to solve them. Every piece opens with its argument." />

    <x-ui.section id="library" class="pt-0">
        <form class="flex flex-col gap-3 sm:flex-row" role="search" action="{{ route('insights.index') }}" method="GET">
            <label class="sr-only" for="q">Search insights</label>
            <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Search titles, summaries and tags" class="field-control flex-1">
            @if($category !== '')<input type="hidden" name="category" value="{{ $category }}">@endif
            <x-ui.button type="submit">Search</x-ui.button>
        </form>

        <nav class="mt-6 flex flex-wrap items-center gap-2" aria-label="Categories">
            <span class="micro mr-2">Category</span>
            <a class="chip {{ $category === '' && $tag === '' ? 'chip-green' : 'chip-ink' }}" href="{{ route('insights.index') }}" @if($category === '' && $tag === '') aria-current="page" @endif>All</a>
            @foreach(\Modules\Publishing\Models\Article::CATEGORIES as $key => $label)
                <a class="chip {{ $category === $key ? 'chip-green' : 'chip-ink' }}" href="{{ route('insights.index', ['category' => $key]) }}" @if($category === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if(count($tags))
            <nav class="mt-3 flex flex-wrap items-center gap-2" aria-label="Tags">
                <span class="micro mr-2">Tags</span>
                @foreach($tags as $t)
                    <a class="chip chip-mono {{ $tag === $t ? 'chip-green' : 'chip-ink' }}" href="{{ route('insights.index', ['tag' => $t]) }}" @if($tag === $t) aria-current="page" @endif>#{{ $t }}</a>
                @endforeach
            </nav>
        @endif

        @if($filtered)
            <p class="mt-6 text-small text-[var(--muted)]" role="status">{{ $articles->total() }} {{ \Illuminate\Support\Str::plural('result', $articles->total()) }}@if($q !== '') for “{{ $q }}”@endif @if($tag !== '') tagged #{{ $tag }}@endif · <a class="link" href="{{ route('insights.index') }}">Clear</a></p>
        @endif

        <div class="mt-10">
            @if($realArticles->isEmpty())
                @if($filtered)
                    <x-ui.empty-state title="No insights match." body="Try another word or clear the filters." cta="Clear filters" :href="route('insights.index')" />
                @else
                    <x-ui.empty-state title="The first write-ups are being prepared." body="We publish only what we have seen and tested." />
                @endif
            @else
                <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" role="list">
                    @foreach($realArticles as $article)
                        <li>@include('publishing::insights.card', ['article' => $article, 'heading' => 'h2'])</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if($articles->hasPages())
            <nav class="mt-12 flex flex-wrap items-center gap-2" aria-label="Pages">
                @if(! $articles->onFirstPage())<a class="btn btn-sm btn-secondary" href="{{ $articles->previousPageUrl() }}">← Previous</a>@endif
                @foreach(range(1, $articles->lastPage()) as $n)
                    @if($n === $articles->currentPage())<span class="chip chip-green chip-mono min-h-11 min-w-11 justify-center" aria-current="page">{{ $n }}</span>@else<a class="chip chip-ink chip-mono" href="{{ $articles->url($n) }}">{{ $n }}</a>@endif
                @endforeach
                @if($articles->hasMorePages())<a class="btn btn-sm btn-secondary" href="{{ $articles->nextPageUrl() }}">Next →</a>@endif
            </nav>
        @endif
    </x-ui.section>
</x-layouts.public>
