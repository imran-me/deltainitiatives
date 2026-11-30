{{-- /insights/{article} (WP7 restyle). Demo articles 404 here. --}}
@php
    abort_if($article->is_demo, 404);
    $img = \Modules\Publishing\Support\Library::image($article->cover_key, $article->cover_path);
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $article->title,
        'description' => implode(' ', $article->summaryLines()),
        'datePublished' => $article->published_at?->toIso8601String(),
        'dateModified' => $article->updated_at?->toIso8601String(),
        'author' => ['@type' => 'Organization', 'name' => $article->author_name],
        'publisher' => ['@type' => 'Organization', 'name' => setting('site_name', 'Delta Initiatives')],
        'image' => $img['src'] ?? null,
        'mainEntityOfPage' => route('insights.show', $article),
    ];
    $shareUrl = urlencode(route('insights.show', $article));
    $shareTitle = urlencode($article->title);
    $relatedReal = $related->reject(fn ($r) => (bool) $r->is_demo);
@endphp
<x-layouts.public :title="$article->title" :description="implode(' ', $article->summaryLines())" :image="$img['src'] ?? null" og-type="article" :json-ld="$jsonLd">
    <section class="tone-paper pt-12 pb-10 md:pt-20">
        <div class="wrap max-w-3xl">
            <nav class="micro" aria-label="Breadcrumb"><a class="link" href="{{ route('insights.index') }}">Insights</a> / {{ $article->categoryName() }}</nav>
            <h1 class="mt-4 text-h1" @if($article->title_bn) data-bn="{{ $article->title_bn }}" @endif>{{ $article->title }}</h1>
            <p class="micro mt-6" lang="en">{{ $article->author_name }} · {{ $article->status_label ?: $article->published_at?->format('j M Y') }} · {{ $article->minutes() }} min read</p>
            <div class="btns mt-6">
                <x-ui.button variant="secondary" size="sm" type="button" data-print>Print or save as PDF</x-ui.button>
                <x-ui.button variant="text" size="sm" :href="route('insights.index')">All insights</x-ui.button>
            </div>
        </div>
    </section>

    <section class="section-pad tone-paper pt-0">
        <div class="wrap grid gap-12 lg:grid-cols-12">
            <aside class="order-2 space-y-8 lg:order-1 lg:col-span-3">
                @if(count($body['toc']))
                    <nav class="lg:sticky lg:top-28" aria-label="Contents">
                        <p class="micro">Contents</p>
                        <ol class="mt-3 space-y-2 text-small">
                            @foreach($body['toc'] as $item)<li><a class="link" href="#{{ $item['id'] }}">{{ $item['title'] }}</a></li>@endforeach
                        </ol>
                    </nav>
                @endif
                <div aria-label="Share">
                    <p class="micro">Share</p>
                    <div class="mt-3 flex flex-wrap gap-2 text-small">
                        <a class="chip chip-ink" data-share="x" href="https://twitter.com/intent/tweet?text={{ $shareTitle }}&url={{ $shareUrl }}" rel="noopener" target="_blank">X</a>
                        <a class="chip chip-ink" data-share="linkedin" href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" rel="noopener" target="_blank">LinkedIn</a>
                        <a class="chip chip-ink" data-share="facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" rel="noopener" target="_blank">Facebook</a>
                        <button type="button" class="chip chip-ink" data-copy-link data-url="{{ route('insights.show', $article) }}">Copy link</button>
                    </div>
                </div>
            </aside>
            <article class="order-1 max-w-3xl lg:order-2 lg:col-span-8 lg:col-start-5">
                <x-publishing::picture :image="$article->cover_key" :upload="$article->cover_path" sizes="(max-width: 760px) 100vw, 760px" :credit="true" :eager="true" class="mb-8 w-full rounded-card" />
                <div class="card border-l-[3px] border-l-[var(--proof-rule)] p-6">
                    <p class="micro">In three lines</p>
                    <ul class="mt-3 list-disc space-y-1 pl-5">@foreach($article->summaryLines() as $line)<li>{{ $line }}</li>@endforeach</ul>
                    @if(count($article->sdgList()))<p class="micro mt-4">SDGs <x-publishing::sdgs :list="$article->sdgList()" /></p>@endif
                </div>
                <div class="prose-delta mt-10">{!! $body['html'] !!}</div>
                @if(count($article->tagList()))
                    <p class="mt-10 flex flex-wrap gap-2">@foreach($article->tagList() as $t)<a class="chip chip-ink chip-mono" href="{{ route('insights.index', ['tag' => $t]) }}">#{{ $t }}</a>@endforeach</p>
                @endif
                <nav class="mt-12 grid gap-4 border-t border-[var(--border)] pt-8 sm:grid-cols-2" aria-label="More articles">
                    @if($prev && ! $prev->is_demo)<a class="link" rel="prev" href="{{ route('insights.show', $prev) }}"><span class="micro block">← Previous</span>{{ $prev->title }}</a>@else<span></span>@endif
                    @if($next && ! $next->is_demo)<a class="link sm:text-right" rel="next" href="{{ route('insights.show', $next) }}"><span class="micro block">Next →</span>{{ $next->title }}</a>@endif
                </nav>
            </article>
        </div>
    </section>

    @if($relatedReal->isNotEmpty())
        <x-ui.section tone="mist" eyebrow="Related" title="Read next">
            <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach($relatedReal as $r)<li>@include('publishing::insights.card', ['article' => $r])</li>@endforeach
            </ul>
        </x-ui.section>
    @endif
</x-layouts.public>
