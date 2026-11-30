{{--
    <x-ui.px-strip :fill="3" />  or  <x-ui.px-strip stage="pitched" />  or  <x-ui.px-strip stage="pitched" :step-label="true" />
    Five-square stage strip ("hollow until proven, solid once proven"). Squares 1..fill are solid; 5 of 5 turns green.
    Props: fill (0-5), stage (IdeaSubmission stage key; overrides fill), label (accessible name; omit when the
    stage word or "Step N" is printed next to it, then the strip is aria-hidden), stepLabel (true = announce
    "Step N of 5" as the accessible name). Colour is never the only signal.
--}}
@props(['fill' => 0, 'stage' => null, 'label' => null, 'stepLabel' => false])
@php
    $stageMap = ['submitted' => 1, 'screened' => 2, 'showcased' => 3, 'pitched' => 4, 'in_talks' => 4, 'piloting' => 4, 'implemented' => 5];
    $stage = $stage instanceof \BackedEnum ? $stage->value : $stage;
    $n = $stage !== null ? ($stageMap[$stage] ?? null) : max(0, min(5, (int) $fill));
    if (! $label && $stepLabel && $n !== null) {
        $label = app()->getLocale() === 'bn' ? '৫ ধাপের '.strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫']).' নম্বর ধাপ' : "Step {$n} of 5";
    }
@endphp
@if($n !== null)
<span {{ $attributes->merge(['class' => 'px-strip']) }} data-fill="{{ $n }}" @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif><i></i><i></i><i></i><i></i><i></i></span>
@endif
