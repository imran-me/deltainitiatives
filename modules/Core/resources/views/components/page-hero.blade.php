{{--
    RETIRED: use <x-ui.page-hero>. Alias kept for pages not yet migrated.
    Old props: eyebrow, title, intro, bangla (ignored: no stacked bn lines), slot (renders under the lead), named slot "visual" (aside).
--}}
@props(['eyebrow' => null, 'title', 'intro' => null, 'bangla' => null])
<x-ui.page-hero :eyebrow="$eyebrow" :title="$title" :lead="$intro" {{ $attributes }}>
    {{ $slot }}
    @if(isset($visual) && trim((string) $visual) !== '')
        <x-slot:aside>{{ $visual }}</x-slot:aside>
    @endif
</x-ui.page-hero>
