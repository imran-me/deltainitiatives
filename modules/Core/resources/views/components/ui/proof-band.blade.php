{{--
    <x-ui.proof-band :outcomes="$outcomes" />
    Props: outcomes (collection of IdeaPortal Outcome rows, spec §6: type pitched_to|in_talks|pilot|implemented, counterparty, date),
           label (default "Ideas taken to:"), min (default 3).
    Self-hides when fewer than `min` real rows. Lists counterparties as text (no logos unless signed elsewhere), no counts.
--}}
@props(['outcomes' => [], 'label' => null, 'min' => 3])
@php
    $bn = app()->getLocale() === 'bn';
    $rows = collect($outcomes)->filter(fn ($o) => filled(data_get($o, 'counterparty')));
    $names = $rows->pluck('counterparty')->unique()->values();
@endphp
@if($rows->count() >= $min)
<div {{ $attributes->merge(['class' => 'border-y border-[var(--border)] py-6']) }}>
    <div class="flex flex-col gap-3 md:flex-row md:items-baseline md:gap-6">
        <p class="micro shrink-0">{{ $label ?? ($bn ? 'যাদের কাছে আইডিয়া নিয়ে গেছি:' : 'Ideas taken to:') }}</p>
        <ul class="flex flex-wrap gap-x-6 gap-y-2 font-semibold text-[var(--heading)]">
            @foreach($names as $name)
                <li>{{ $name }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif
