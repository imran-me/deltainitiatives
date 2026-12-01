{{--
    <x-ui.service-tile :service="$service" />
    Props: service (CMS Service model, spec §6: slug, title_en/bn, outcome_en/bn, icon), heading (tag, default h3).
    24px line icon, title, 1-line outcome, "Delivered by Delta talent". Links to /services/{slug}.
--}}
@props(['service', 'heading' => 'h3'])
@php
    $bn = app()->getLocale() === 'bn';
    $title = ($bn ? data_get($service, 'title_bn') : null) ?: data_get($service, 'title_en') ?: data_get($service, 'title');
    $outcome = ($bn ? data_get($service, 'outcome_bn') : null) ?: data_get($service, 'outcome_en') ?: data_get($service, 'outcome');
    $slug = data_get($service, 'slug');
    $href = $slug ? (\Illuminate\Support\Facades\Route::has('services.show') ? route('services.show', $slug) : url('/services/'.$slug)) : null;
    $icon = data_get($service, 'icon');
@endphp
<article {{ $attributes->merge(['class' => 'card flex h-full flex-col p-6']) }}>
    <span class="text-[var(--heading)]" aria-hidden="true">
        @if($icon)
            <x-icon :name="$icon" :stroke="1.5" class="size-6" />
        @else
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 4 21 20H3Z"/></svg>
        @endif
    </span>
    <{{ $heading }} class="mt-4 text-[1.1875rem] font-bold leading-snug text-[var(--heading)]">
        @if($href)<a href="{{ $href }}" class="card-link hover:underline hover:underline-offset-4">{{ $title }}</a>@else{{ $title }}@endif
    </{{ $heading }}>
    @if($outcome)<p class="mt-2">{{ $outcome }}</p>@endif
    <p class="micro mt-auto pt-4">{{ $bn ? 'ডেল্টা ট্যালেন্টের হাতে তৈরি' : 'Delivered by Delta talent' }}</p>
    @if($href)<span class="tile-arrow" aria-hidden="true">→</span>@endif
</article>
