{{-- /ideas: showcase of published, consented ideas (spec §5). Filters: stage chips (each shows its own strip), sector, SDG. Plain GET form; JS only auto-submits. No votes. --}}
@php
    $t = 'ideaportal::ideas.public.';
    $loc = app()->getLocale() === 'bn' ? 'bn' : 'en';
    // On the Bangla page, the intro changes only together with the approved founder wording.
    $showFounder = $founderIdeas->isNotEmpty();
    $intro = ['lead' => ($showFounder ? $founderWords['hero'] ?? null : null) ?: __($t.'lead'),
        'meta' => ($showFounder ? $founderWords['meta'] ?? null : null) ?: __($t.'meta_description')];
    $filtered = $filters['sector'] !== '' || $filters['stage'] !== '' || $filters['sdg'] > 0;
    $sectorOptions = collect($sectors)->map(fn ($s) => $s[$loc] ?? $s['en'])->all();
    $sdgOptions = collect($sdgs)->map(fn ($s, $n) => 'SDG '.$n.' · '.($s[$loc] ?? $s['en']))->all();
    $stageChips = array_merge(
        [['value' => '', 'label' => __($t.'all'), 'stage' => null]],
        array_map(fn ($s) => ['value' => $s, 'label' => __('ideaportal::ideas.stages.'.$s), 'stage' => $s], $stages),
    );
@endphp
<x-layouts.public :title="__($t.'meta_title')" :description="$intro['meta']">
    <x-ui.page-hero
        :eyebrow="__($t.'eyebrow')"
        :title="__($t.'title')"
        :lead="$intro['lead']"
        :ctas="[
            ['label' => __($t.'submit'), 'href' => localized_route('ideas.create')],
            ['label' => __($t.'judge'), 'href' => route('ideas.how-we-judge'), 'variant' => 'secondary'],
        ]" />

    {{-- With no public ideas yet, the founder's ideas open the page; later, the submitted ideas come first. --}}
    @if($showFounder && $total === 0)
        @include('publishing::ideas.founder')
    @endif

    <x-ui.section tone="mist" id="ideas">
        @if($total > 0)
            <form method="GET" action="{{ localized_route('public-ideas.index') }}" class="filters" aria-label="{{ __($t.'filters') }}">
                <fieldset class="filter-group">
                    <legend class="micro mb-2.5">{{ __($t.'stage') }}</legend>
                    <div class="filter-chips">
                        @foreach($stageChips as $chip)
                            <label class="fchip">
                                <input type="radio" name="stage" value="{{ $chip['value'] }}" @checked($filters['stage'] === $chip['value']) data-autosubmit="pointer">
                                <span>@if($chip['stage'])<x-ui.px-strip :stage="$chip['stage']" />@endif{{ $chip['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="filter-row">
                    <x-form.select class="filter-field" name="sector" :label="__($t.'sector')" :options="$sectorOptions" :placeholder="__($t.'all')" :value="$filters['sector']" data-autosubmit="pointer" />
                    <x-form.select class="filter-field" name="sdg" :label="__($t.'sdg')" :options="$sdgOptions" :placeholder="__($t.'all')" :value="$filters['sdg'] ?: ''" data-autosubmit="pointer" />
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.button variant="secondary" size="sm">{{ __($t.'apply') }}</x-ui.button>
                        @if($filtered)
                            <a href="{{ localized_route('public-ideas.index') }}" class="link inline-flex min-h-11 items-center text-small">{{ __($t.'clear') }}</a>
                        @endif
                    </div>
                    <output class="micro filter-count" aria-live="polite">{{ trans_choice($t.'count_of', $total, ['shown' => $ideas->count(), 'total' => $total]) }}</output>
                </div>
            </form>

            @if($ideas->isNotEmpty())
                <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" role="list">
                    @foreach($ideas as $idea)
                        <li data-reveal><x-ui.idea-card :idea="$idea" heading="h2" /></li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state :title="__($t.'empty_filtered')" :cta="__($t.'clear')" :href="localized_route('public-ideas.index')" />
            @endif
        @else
            <x-ui.empty-state :title="__($t.'empty_title')" :body="__($t.'empty_body')" :cta="__($t.'submit')" :href="localized_route('ideas.create')" heading="h2" />
        @endif
    </x-ui.section>

    <x-ui.trust-band />

    @if($showFounder && $total > 0)
        @include('publishing::ideas.founder')
    @endif

    <x-ui.section tone="navy" id="your-turn" :eyebrow="__($t.'turn_eyebrow')" :title="__($t.'turn_title')" :lead="__($t.'turn_body')">
        <div class="btns items-center">
            <a href="{{ localized_route('ideas.create') }}" class="btn btn-lg light"><span>{{ __($t.'submit') }}</span><span aria-hidden="true">→</span></a>
            <a href="{{ route('ideas.how-we-judge') }}" class="link inline-flex min-h-11 items-center gap-1">{{ __($t.'judge') }} <span aria-hidden="true">→</span></a>
        </div>
    </x-ui.section>
</x-layouts.public>
