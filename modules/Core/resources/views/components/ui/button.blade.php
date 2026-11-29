{{--
    <x-ui.button href="/hire" variant="primary|secondary|text" size="sm|md|lg" icon="arrow-right">Label</x-ui.button>
    Props: variant (primary = green fill, secondary = navy outline, text), href (renders <a>; omitted renders <button>),
           size (sm|md|lg, default md = 48px tall), type (button type, default submit), icon (optional x-icon name, trailing).
    Pill, min-width, never fixed width. Replaces x-button.
--}}
@props(['variant' => 'primary', 'href' => null, 'size' => 'md', 'type' => 'submit', 'icon' => null])
@php
    $classes = 'btn btn-'.(in_array($variant, ['primary', 'secondary', 'text'], true) ? $variant : 'primary')
        .($size === 'sm' ? ' btn-sm' : ($size === 'lg' ? ' btn-lg' : ''));
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span>{{ $slot }}</span>@if($icon)<x-icon :name="$icon" class="size-4" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        <span>{{ $slot }}</span>@if($icon)<x-icon :name="$icon" class="size-4" />@endif
    </button>
@endif
