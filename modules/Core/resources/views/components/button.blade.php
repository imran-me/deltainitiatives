{{--
    RETIRED: use <x-ui.button>. Kept as an alias so pages not yet migrated still render on the new tokens.
    <x-button href="..." variant="primary|dark|outline|outline-light|ghost|light|danger" size="sm|md|lg" icon="arrow-right">Label</x-button>
    Old variants map: primary -> primary (green), dark/outline/outline-light/light -> secondary, ghost -> text, danger -> primary.
--}}
@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconLeft' => null,
    'type' => 'submit',
])
@php
    $map = ['primary' => 'primary', 'dark' => 'secondary', 'outline' => 'secondary', 'outline-light' => 'secondary', 'light' => 'secondary', 'ghost' => 'text', 'danger' => 'primary', 'secondary' => 'secondary', 'text' => 'text'];
    $classes = 'btn btn-'.($map[$variant] ?? 'primary').(in_array($size, ['xs', 'sm'], true) ? ' btn-sm' : ($size === 'lg' ? ' btn-lg' : ''));
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($iconLeft)<x-icon :name="$iconLeft" class="size-4" />@endif
        <span>{{ $slot }}</span>
        @if($icon)<x-icon :name="$icon" class="size-4" />@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($iconLeft)<x-icon :name="$iconLeft" class="size-4" />@endif
        <span>{{ $slot }}</span>
        @if($icon)<x-icon :name="$icon" class="size-4" />@endif
    </button>
@endif
