{{-- One insight card. Vars: $article. --}}
<a class="card card-link flex h-full flex-col overflow-hidden" href="{{ route('insights.show', $article) }}">
    <x-publishing::picture :image="$article->cover_key" :upload="$article->cover_path" sizes="(max-width: 760px) 100vw, 33vw" class="aspect-[16/9] w-full object-cover" />
    <div class="flex flex-1 flex-col p-6">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.chip :mono="true">{{ $article->categoryName() }}</x-ui.chip>
            @if($article->status_label)<x-ui.chip tone="green">{{ $article->status_label }}</x-ui.chip>@endif
        </div>
        <{{ $heading ?? 'h3' }} class="mt-4 text-h3">{{ $article->title }}</{{ $heading ?? 'h3' }}>
        <p class="mt-3 flex-1 text-[var(--muted)]">{{ \Illuminate\Support\Str::limit(implode(' ', $article->summaryLines()), 140) }}</p>
        <p class="micro mt-5" lang="en">{{ $article->minutes() }} min read</p>
    </div>
</a>
