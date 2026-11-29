{{--
    <x-ui.page-hero eyebrow="Ideas" title="Ideas with a buyer" lead="..." :ctas="[['label' => 'Submit an idea', 'href' => '/submit-an-idea'], ['label' => 'How we judge', 'href' => '...', 'variant' => 'secondary']]" />
    Props: eyebrow (mono, 1-2 words), title (H1; the signature red full stop is added automatically: "." in EN, "।" in BN.
           A trailing "." or "।" in the title is replaced, so pass it with or without), lead, ctas (array of [label, href, variant?]),
           tone (paper|mist, default paper), display (bool: use display size, home hero only),
           split (string, optional: the trailing part of the title that stays solid; the part before it renders
           hollow/outlined on its own line. EN only: under :lang(bn) .hollow falls back to muted colour).
    Slot "aside" renders on the right on desktop / below on mobile. Default slot renders under the CTAs.
    Replaces x-page-hero.
--}}
@props(['eyebrow' => null, 'title', 'lead' => null, 'ctas' => [], 'tone' => 'paper', 'display' => false, 'split' => null])
@php
    $stopChar = app()->getLocale() === 'bn' || preg_match('/\p{Bengali}/u', (string) $title) ? '।' : '.';
    $base = preg_replace('/[\.।]\s*$/u', '', trim((string) $title));
    $hasAside = isset($aside) && trim((string) $aside) !== '';
    $hollowPart = null;
    $solidPart = $base;
    if ($split) {
        $splitBase = preg_replace('/[\.।]\s*$/u', '', trim((string) $split));
        if ($splitBase !== '' && $splitBase !== $base && str_ends_with($base, $splitBase)) {
            $hollowPart = trim(mb_substr($base, 0, mb_strlen($base) - mb_strlen($splitBase)));
            $solidPart = $splitBase;
        }
    }
@endphp
<section {{ $attributes->merge(['class' => 'tone-'.($tone === 'mist' ? 'mist' : 'paper').' pt-12 pb-16 md:pt-20 md:pb-24']) }}>
    <div @class(['wrap', 'grid gap-12 lg:grid-cols-[1.15fr_1fr] lg:items-center' => $hasAside])>
        <div>
            @if($eyebrow)
                <p class="micro">{{ $eyebrow }}</p>
            @endif
            <h1 @class(['mt-4', 'text-display' => $display, 'text-h1' => ! $display])>@if($hollowPart)<span class="hollow block">{{ $hollowPart }}</span> <span class="block">{{ $solidPart }}<span class="full-stop">{{ $stopChar }}</span></span>@else{{ $base }}<span class="full-stop">{{ $stopChar }}</span>@endif</h1>
            @if($lead)
                <p class="lead mt-6">{{ $lead }}</p>
            @endif
            @if($ctas)
                <div class="btns mt-8">
                    @foreach($ctas as $cta)
                        <x-ui.button :href="$cta['href'] ?? $cta[1] ?? null" :variant="$cta['variant'] ?? $cta[2] ?? ($loop->first ? 'primary' : 'secondary')">{{ $cta['label'] ?? $cta[0] ?? '' }}</x-ui.button>
                    @endforeach
                </div>
            @endif
            {{ $slot }}
        </div>
        @if($hasAside)
            <div>{{ $aside }}</div>
        @endif
    </div>
    @isset($below)
        @if(trim((string) $below) !== '')
            {{-- Slot "below": full width under the hero grid (e.g. the home Real-Problem Test strip). --}}
            <div class="wrap">{{ $below }}</div>
        @endif
    @endisset
</section>
