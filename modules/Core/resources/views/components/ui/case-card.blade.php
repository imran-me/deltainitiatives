{{--
    <x-ui.case-card :case="$caseStudy" :number="1" :wide="true" />
    Props: case (Publishing CaseStudy, spec §6: slug, title_en/bn, outcome_en/bn), number (int for "CASE 01"),
           outcome (optional override for the chip text), wide (bool, larger layout for the home proof section), heading (tag, default h3).
    "CASE 01", title, outcome chip, "Read the case →" link to /impact/{slug}.
--}}
@props(['case', 'number' => 1, 'outcome' => null, 'wide' => false, 'heading' => 'h3'])
@php
    $bn = app()->getLocale() === 'bn';
    $title = ($bn ? data_get($case, 'title_bn') : null) ?: data_get($case, 'title_en') ?: data_get($case, 'title');
    $outcome = $outcome ?? (($bn ? data_get($case, 'outcome_bn') : null) ?: data_get($case, 'outcome_en'));
    $slug = data_get($case, 'slug');
    $href = $slug ? (\Illuminate\Support\Facades\Route::has('impact.show') ? route('impact.show', $slug) : url('/impact/'.$slug)) : null;
@endphp
<article {{ $attributes->merge(['class' => 'card flex flex-col gap-4 '.($wide ? 'p-8 md:flex-row md:items-end md:justify-between md:p-10' : 'h-full p-6')]) }}>
    <div class="max-w-3xl">
        <p class="micro" lang="en">CASE {{ str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}</p>
        <{{ $heading }} @class(['mt-3', 'text-h2' => $wide, 'text-h3' => ! $wide])>{{ $title }}</{{ $heading }}>
        @if($outcome)
            <div class="mt-4"><x-ui.chip tone="green" :mono="true" class="whitespace-normal">{{ $outcome }}</x-ui.chip></div>
        @endif
    </div>
    @if($href)
        <a href="{{ $href }}" class="link card-link shrink-0">{{ $bn ? 'কেসটি পড়ুন' : 'Read the case' }} <span aria-hidden="true">→</span></a>
    @endif
</article>
