{{--
    RETIRED: use the eyebrow/title/lead props of <x-ui.section>. Alias kept for pages not yet migrated.
    Props: eyebrow, title, intro, align (left|center), dark (ignored: tone comes from the section), as (heading tag, default h2).
--}}
@props(['eyebrow' => null, 'title', 'intro' => null, 'align' => 'left', 'dark' => false, 'as' => 'h2'])
<div {{ $attributes->merge(['class' => ($align === 'center' ? 'mx-auto text-center ' : '').'max-w-3xl']) }} data-reveal>
    @if($eyebrow)
        <p class="micro">{{ $eyebrow }}</p>
    @endif
    <{{ $as }} class="mt-3 text-h2">{{ $title }}</{{ $as }}>
    @if($intro)
        <p @class(['lead mt-4', 'mx-auto' => $align === 'center'])>{{ $intro }}</p>
    @endif
    {{ $slot }}
</div>
