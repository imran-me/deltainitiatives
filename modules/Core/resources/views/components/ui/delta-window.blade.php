{{--
    <x-ui.delta-window :img="asset('images/team/summit.webp')" alt="Delta team at the Bangladesh AI Business Summit 2026" />
    Δ-shaped photo mask. Max once per page. Real, consented photos only; real alt text required.
    Props: img (URL), alt (required), width/height (intrinsic, default 1120 x 1000), lazy (bool, default true).
    Renders nothing without an image (never a placeholder).
--}}
@props(['img' => null, 'alt' => '', 'width' => 1120, 'height' => 1000, 'lazy' => true])
@if($img)
<figure {{ $attributes->merge(['class' => 'delta-window']) }}>
    <img src="{{ $img }}" alt="{{ $alt }}" width="{{ $width }}" height="{{ $height }}" @if($lazy) loading="lazy" @endif decoding="async">
</figure>
@endif
