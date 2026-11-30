{{--
    <x-ui.idea-card :idea="$publicIdea" :tilt="0" />
    Props: idea (PublicIdea; fields read from its IdeaSubmission per spec §6: sector, title, problem, who_pays,
           implementer, stage, public_code, sdg_tags, authors), tilt (degrees, home hero stack only), heading (tag, default h3).
    Anatomy (Creative Upgrade, Ideas #1): header bar (lock + mono ID left, mono sector right) · title (2 lines) ·
    problem one-liner · dotted-leader rows Who pays / Who implements · stage strip + stage word, SDG marks ·
    footer author · "Authored <date>" and an arrow. Whole card is clickable (.card-link::after).
    The green corner wedge appears only when the stage is implemented (Ideas #2). No votes shown.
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
    $stage = is_string($stage) ? $stage : null;
    $stageLabel = $stage ? (\Illuminate\Support\Facades\Lang::has('ideaportal::ideas.stages.'.$stage) ? __('ideaportal::ideas.stages.'.$stage) : \Illuminate\Support\Str::headline($stage)) : null;
    $implemented = $stage === 'implemented';
    $sector = $sub instanceof \Modules\IdeaPortal\Models\IdeaSubmission ? $sub->sectorLabel() : $get('sector');
    $code = data_get($sub, 'public_code') ?? $get('public_code');
    $authors = data_get($sub, 'authors');
    $author = $authors && count($authors) ? collect($authors)->pluck('name')->filter()->join(', ') : $get('author_name');
    $date = data_get($sub, 'submitted_at') ?? $get('created_at') ?? $get('published_at');
    $sdgs = collect((array) (data_get($sub, 'sdg_tags') ?? []))->map(fn ($n) => (int) $n)
        ->filter(fn ($n) => $n > 0 && config("core.taxonomy.sdgs.$n"))->unique()->values();
    $loc = $bn ? 'bn' : 'en';
    $slug = data_get($idea, 'slug');
    $href = $slug && \Illuminate\Support\Facades\Route::has('public-ideas.show') ? route('public-ideas.show', $slug) : null;
    $rows = [
        [$bn ? 'কে টাকা দেবে' : 'Who pays', $get('who_pays')],
        [$bn ? 'কে বাস্তবায়ন করবে' : 'Who implements', $get('implementer')],
    ];
@endphp
<article {{ $attributes->merge(['class' => 'card idea'.($implemented ? ' is-implemented' : '')]) }} @if($tilt) style="rotate: {{ (float) $tilt }}deg" @endif>
    @if($code || $sector)
        <header class="idea-head">
            @if($code)
                <span class="idea-id" lang="en">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M9 15.5l2 2 4-4"/></svg>
                    <span class="sr-only">{{ $bn ? 'রসিদ আইডি' : 'Receipt ID' }} </span>{{ $code }}
                </span>
            @else
                <span></span>
            @endif
            @if($sector)<span class="idea-sector">{{ $sector }}</span>@endif
        </header>
    @endif
    <div class="idea-body">
        <{{ $heading }} class="idea-title">
            @if($href)<a href="{{ $href }}" class="card-link">{{ $title }}</a>@else{{ $title }}@endif
        </{{ $heading }}>
        @if($problem)
            <p class="idea-problem">{{ \Illuminate\Support\Str::limit(strip_tags((string) $problem), 140) }}</p>
        @endif
        <dl class="rows">
            @foreach($rows as [$label, $value])
                <div><dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : '—' }}</dd></div>
            @endforeach
        </dl>
        @if($stageLabel || $sdgs->isNotEmpty())
            <div class="idea-stage">
                @if($stageLabel)
                    <span class="stage"><x-ui.px-strip :stage="$stage" :step-label="true" /><span>{{ $stageLabel }}</span></span>
                @else
                    <span></span>
                @endif
                @if($sdgs->isNotEmpty())
                    <span class="idea-sdgs" lang="en">
                        @foreach($sdgs->take(3) as $n)
                            <span class="sdg" title="{{ config("core.taxonomy.sdgs.$n.$loc") ?? config("core.taxonomy.sdgs.$n.en") }}"><i aria-hidden="true"></i>{{ $loop->first ? 'SDG ' : '' }}{{ $n }}</span>
                        @endforeach
                        @if($sdgs->count() > 3)<span class="sdg">+{{ $sdgs->count() - 3 }}</span>@endif
                    </span>
                @endif
            </div>
        @endif
    </div>
    @if($author || $date || $href)
        <footer class="idea-foot">
            <span>
                @if($author)<b>{{ $author }}</b>@endif
                @if($author && $date) · @endif
                @if($date){{ $bn ? 'রচনার তারিখ' : 'Authored' }} <span lang="en">{{ \Illuminate\Support\Carbon::parse($date)->format('j M Y') }}</span>@endif
            </span>
            @if($href)<span class="arr" aria-hidden="true">→</span>@endif
        </footer>
    @endif
    @if($implemented)<span class="wedge" aria-hidden="true"></span>@endif
</article>
