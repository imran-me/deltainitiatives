{{-- /ideas: showcase of published, consented ideas (spec §5). Filters: sector, SDG, stage. No votes. --}}
@php
    $t = 'ideaportal::ideas.public.';
    $loc = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $filtered = $filters['sector'] !== '' || $filters['stage'] !== '' || $filters['sdg'] > 0;
    $sectorOptions = collect($sectors)->map(fn ($s) => $s[$loc] ?? $s['en'])->all();
    $sdgOptions = collect($sdgs)->map(fn ($s, $n) => $n.' · '.($s[$loc] ?? $s['en']))->all();
    $stageOptions = collect($stages)->mapWithKeys(fn ($s) => [$s => __('ideaportal::ideas.stages.'.$s)])->all();
@endphp
<x-layouts.public :title="__($t.'meta_title')" :description="__($t.'meta_description')">
    <x-ui.page-hero
        :eyebrow="__($t.'eyebrow')"
        :title="__($t.'title')"
        :lead="__($t.'lead')"
        :ctas="[
            ['label' => __($t.'submit'), 'href' => localized_route('ideas.create')],
            ['label' => __($t.'judge'), 'href' => route('ideas.how-we-judge'), 'variant' => 'secondary'],
        ]" />

    <x-ui.section tone="mist" id="ideas">
        @if($total > 0)
            <form method="GET" action="{{ localized_route('public-ideas.index') }}" class="mb-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end" aria-label="{{ __($t.'filters') }}">
                <x-form.select name="sector" :label="__($t.'sector')" :options="$sectorOptions" :placeholder="__($t.'all')" :value="$filters['sector']" />
                <x-form.select name="sdg" :label="__($t.'sdg')" :options="$sdgOptions" :placeholder="__($t.'all')" :value="$filters['sdg'] ?: ''" />
                <x-form.select name="stage" :label="__($t.'stage')" :options="$stageOptions" :placeholder="__($t.'all')" :value="$filters['stage']" />
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.button variant="secondary">{{ __($t.'apply') }}</x-ui.button>
                    @if($filtered)
                        <a href="{{ localized_route('public-ideas.index') }}" class="link text-small">{{ __($t.'clear') }}</a>
                    @endif
                </div>
            </form>

            <p class="micro mb-6" aria-live="polite">{{ trans_choice($t.'count', $ideas->count(), ['count' => $ideas->count()]) }}</p>

            @if($ideas->isNotEmpty())
                <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" role="list">
                    @foreach($ideas as $idea)
                        <li data-reveal><x-ui.idea-card :idea="$idea" /></li>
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
</x-layouts.public>
