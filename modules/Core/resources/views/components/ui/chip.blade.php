{{--
    <x-ui.chip tone="green|ink|signal" :mono="true">Showcased</x-ui.chip>
    Status, sector and SDG chips. Always carry text (never colour alone).
    Props: tone (green = works/verified, ink = neutral, signal = live/deadline: red dot only, text stays navy), mono (JetBrains caps).
--}}
@props(['tone' => 'ink', 'mono' => false])
<span {{ $attributes->merge(['class' => 'chip chip-'.(in_array($tone, ['green', 'ink', 'signal'], true) ? $tone : 'ink').($mono ? ' chip-mono' : '')]) }}>{{ $slot }}</span>
