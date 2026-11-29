{{--
    <x-ui.idea-card :idea="$publicIdea" :tilt="0" />
    Props: idea (PublicIdea; fields read from its IdeaSubmission per spec §6: sector, title, problem, who_pays,
           implementer, stage, public_code, authors), tilt (degrees, home hero stack only), heading (tag, default h3).
    sector chip · title (2 lines) · problem one-liner · Who pays / Who implements / Stage · author + "Authored <date>" + mono ID with lock-check.
    No votes shown.
--}}
@props(['idea', 'tilt' => 0, 'heading' => 'h3'])
@php
    $bn = app()->getLocale() === 'bn';
    $sub = data_get($idea, 'submission') ?? data_get($idea, 'ideaSubmission') ?? $idea;
    $get = fn (string $key) => data_get($idea, $key) ?? data_get($sub, $key);
    $title = $get('title');
    $problem = $get('problem_summary') ?? $get('problem') ?? $get('summary');
    // WP4: PublicIdea has a legacy integer "stage" and free-text "area"; the submission holds the real stage/sector/code.
    $stage = data_get($sub, 'stage') ?? $get('stage');
    $stage = $stage instanceof \BackedEnum ? $stage->value : $stage;
    $stageLabels = $bn
        ? ['submitted' => 'জমা হয়েছে', 'screened' => 'যাচাই হয়েছে', 'showcased' => 'প্রদর্শিত', 'pitched' => 'উপস্থাপিত', 'in_talks' => 'আলোচনায়', 'piloting' => 'পাইলট চলছে', 'implemented' => 'বাস্তবায়িত', 'declined' => 'বাতিল']
        : [];
    $stageLabel = $stage ? ($stageLabels[$stage] ?? \Illuminate\Support\Str::headline((string) $stage)) : null;
    $sector = $sub instanceof \Modules\IdeaPortal\Models\IdeaSubmission ? $sub->sectorLabel() : $get('sector');
    $code = data_get($sub, 'public_code') ?? $get('public_code');
    $authors = data_get($sub, 'authors');
    $author = $authors && count($authors) ? collect($authors)->pluck('name')->filter()->join(', ') : $get('author_name');
    $date = data_get($sub, 'submitted_at') ?? $get('created_at') ?? $get('published_at');
    $slug = data_get($idea, 'slug');
    $href = $slug && \Illuminate\Support\Facades\Route::has('public-ideas.show') ? route('public-ideas.show', $slug) : null;
    $rows = [
        [$bn ? 'কে টাকা দেবে' : 'Who pays', $get('who_pays')],
        [$bn ? 'কে বাস্তবায়ন করবে' : 'Who implements', $get('implementer')],
        [$bn ? 'পর্যায়' : 'Stage', $stageLabel],
    ];
@endphp
<article {{ $attributes->merge(['class' => 'card flex h-full flex-col p-6']) }} @if($tilt) style="rotate: {{ (float) $tilt }}deg" @endif>
    @if($sector)
        <div><x-ui.chip tone="ink" :mono="true">{{ $sector }}</x-ui.chip></div>
    @endif
    <{{ $heading }} class="mt-4 line-clamp-2 text-h3">
        @if($href)<a href="{{ $href }}" class="card-link hover:underline hover:underline-offset-4">{{ $title }}</a>@else{{ $title }}@endif
    </{{ $heading }}>
    @if($problem)
        <p class="mt-2 line-clamp-2">{{ \Illuminate\Support\Str::limit(strip_tags((string) $problem), 140) }}</p>
    @endif
    <dl class="mt-5 divide-y divide-[var(--border)] border-y border-[var(--border)] text-small">
        @foreach($rows as [$label, $value])
            <div class="flex justify-between gap-4 py-2">
                <dt class="text-[var(--muted)]">{{ $label }}</dt>
                <dd class="flex items-center justify-end gap-2 text-right font-semibold text-[var(--heading)]">@if($loop->last && $stage)<x-ui.px-strip :stage="$stage" />@endif<span>{{ filled($value) ? $value : '—' }}</span></dd>
            </div>
        @endforeach
    </dl>
    <footer class="mt-auto pt-5 text-small">
        @if($author)<p class="font-semibold text-[var(--heading)]">{{ $author }}</p>@endif
        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[var(--muted)]">
            @if($date)<span>{{ $bn ? 'রচনার তারিখ' : 'Authored' }} <span lang="en">{{ \Illuminate\Support\Carbon::parse($date)->format('j M Y') }}</span></span>@endif
            @if($code)
                <span class="inline-flex items-center gap-1 font-mono text-micro tracking-[0.08em] text-[var(--heading)]" lang="en">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M9 15.5l2 2 4-4"/></svg>
                    <span class="sr-only">{{ $bn ? 'রসিদ আইডি' : 'Receipt ID' }} </span>{{ $code }}
                </span>
            @endif
        </p>
    </footer>
</article>
