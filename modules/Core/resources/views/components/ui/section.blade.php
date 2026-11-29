{{--
    <x-ui.section tone="paper|mist|navy" id="how" eyebrow="How it works" title="..." lead="..." heading="h2" align="left|center">...</x-ui.section>
    Every page section uses it. Props: tone (default paper), id, eyebrow (mono micro-label, 1-2 words), title, lead,
    heading (tag for title, default h2), align (left|center), number (optional frame label like "01 / 05").
    Slot "actions" renders next to the heading (e.g. an "All ideas →" link).
--}}
@props(['tone' => 'paper', 'id' => null, 'eyebrow' => null, 'title' => null, 'lead' => null, 'heading' => 'h2', 'align' => 'left', 'number' => null])
@php
    $tone = in_array($tone, ['paper', 'mist', 'navy'], true) ? $tone : 'paper';
    $center = $align === 'center';
    $headingId = $id ? $id.'-title' : null;
@endphp
<section @if($id) id="{{ $id }}" @endif @if($title && $headingId) aria-labelledby="{{ $headingId }}" @endif {{ $attributes->merge(['class' => 'section-pad tone-'.$tone]) }}>
    <div class="wrap">
        @if($eyebrow || $title || $lead || isset($actions))
            <div @class(['mb-10 md:mb-12', 'flex flex-col gap-6 md:flex-row md:items-end md:justify-between' => isset($actions) && ! $center, 'mx-auto text-center' => $center]) data-reveal>
                <div @class(['max-w-3xl', 'mx-auto' => $center])>
                    @if($eyebrow || $number)
                        <p class="micro">@if($number)<span lang="en">{{ $number }}</span>@if($eyebrow) · @endif @endif{{ $eyebrow }}</p>
                    @endif
                    @if($title)
                        <{{ $heading }} @if($headingId) id="{{ $headingId }}" @endif class="mt-3 text-h2">{{ $title }}</{{ $heading }}>
                    @endif
                    @if($lead)
                        <p @class(['lead mt-4', 'mx-auto' => $center])>{{ $lead }}</p>
                    @endif
                </div>
                @isset($actions)
                    <div class="shrink-0">{{ $actions }}</div>
                @endisset
            </div>
        @endif
        {{ $slot }}
    </div>
</section>
