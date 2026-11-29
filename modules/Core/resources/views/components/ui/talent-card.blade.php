{{--
    <x-ui.talent-card :talent="$talent" />
    Props: talent (Talent model, spec §6: slug, name_en/name_bn, discipline, skills json, availability project|monthly|busy,
           verified_at, photo, photo_consent_at), heading (tag, default h3).
    1:1 photo, name, discipline, 3 skill chips, availability pill, "Verified by Delta" badge, CTA "Hire via Delta" -> /hire?talent={slug}.
    Renders nothing unless verified_at and photo_consent_at are set. No email, phone or rates.
--}}
@props(['talent', 'heading' => 'h3'])
@php
    $bn = app()->getLocale() === 'bn';
    $visible = filled(data_get($talent, 'verified_at')) && filled(data_get($talent, 'photo_consent_at'));
    $name = ($bn ? data_get($talent, 'name_bn') : null) ?: data_get($talent, 'name_en') ?: data_get($talent, 'name');
    $slug = data_get($talent, 'slug');
    $photo = data_get($talent, 'photo');
    $photoUrl = $photo ? (\Illuminate\Support\Str::startsWith($photo, ['http', '/']) ? $photo : \Illuminate\Support\Facades\Storage::disk('public')->url($photo)) : null;
    $skills = collect(data_get($talent, 'skills') ?? [])->take(3);
    $availability = data_get($talent, 'availability');
    $availability = $availability instanceof \BackedEnum ? $availability->value : $availability;
    $availLabels = $bn
        ? ['project' => 'প্রজেক্টের জন্য', 'monthly' => 'মাসিক', 'busy' => 'এখন ব্যস্ত']
        : ['project' => 'Project', 'monthly' => 'Monthly', 'busy' => 'Busy for now'];
    $profile = $slug && \Illuminate\Support\Facades\Route::has('talent.show') ? route('talent.show', $slug) : null;
    $hire = (\Illuminate\Support\Facades\Route::has('hire') ? route('hire') : url('/hire')).'?talent='.urlencode((string) $slug);
@endphp
@if($visible)
<article {{ $attributes->merge(['class' => 'card flex h-full flex-col overflow-hidden']) }}>
    {{-- Full natural colour always; hover A (lift, photo breathes) comes from .card:has(> .portrait). Hollow monogram when there is no photo. --}}
    <div class="portrait portrait-sq">
        @if($photoUrl)
            <img src="{{ $photoUrl }}" alt="{{ $name }}" width="480" height="480" loading="lazy" decoding="async">
        @else
            <div class="grid size-full place-items-center bg-[var(--surface-alt)]" aria-hidden="true"><span class="hollow text-7xl font-extrabold tracking-tight">{{ initials($name) }}</span></div>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <x-ui.chip tone="green" :mono="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7"/></svg>
                {{ $bn ? 'ডেল্টা যাচাইকৃত' : 'Verified by Delta' }}
            </x-ui.chip>
            {{-- Availability as a square: solid = available (project / monthly), hollow = busy for now. --}}
            @if($availability && isset($availLabels[$availability]))
                <span class="inline-flex items-center gap-2 text-small text-[var(--text)]">
                    <i aria-hidden="true" @class(['block size-3', 'bg-[var(--px-done)]' => $availability !== 'busy', 'shadow-[inset_0_0_0_1.5px_var(--px-off)]' => $availability === 'busy'])></i>{{ $availLabels[$availability] }}
                </span>
            @endif
        </div>
        <{{ $heading }} class="mt-3 text-h3">
            @if($profile)<a href="{{ $profile }}" class="person-name">{{ $name }}</a>@else<span class="person-name">{{ $name }}</span>@endif
        </{{ $heading }}>
        @if($discipline = data_get($talent, 'discipline'))
            <p class="text-small text-[var(--muted)]">{{ $discipline }}</p>
        @endif
        @if($skills->isNotEmpty())
            <ul class="mt-3 flex flex-wrap gap-2" aria-label="{{ $bn ? 'দক্ষতা' : 'Skills' }}">
                @foreach($skills as $skill)
                    <li><x-ui.chip tone="ink">{{ is_array($skill) ? ($skill['name'] ?? '') : $skill }}</x-ui.chip></li>
                @endforeach
            </ul>
        @endif
        <div class="mt-auto pt-5">
            <x-ui.button variant="secondary" size="sm" :href="$hire" class="w-full">{{ $bn ? 'ডেল্টার মাধ্যমে নিন' : 'Hire via Delta' }}<span class="sr-only">: {{ $name }}</span></x-ui.button>
        </div>
    </div>
</article>
@endif
