{{--
    <x-ui.empty-state title="The first ideas are being screened." body="Yours could be one of them." cta="Submit an idea" :href="route('ideas.create')" />
    For every list with no real rows. Props: title, body, cta (label), href, secondaryCta, secondaryHref, heading (tag, default h3).
    Slot renders extra content under the body. Never placeholder tiles.
--}}
@props(['title', 'body' => null, 'cta' => null, 'href' => null, 'secondaryCta' => null, 'secondaryHref' => null, 'heading' => 'h3'])
<div {{ $attributes->merge(['class' => 'rounded-card border border-dashed border-[var(--border)] bg-[var(--surface-alt)] px-6 py-12 text-center md:py-16']) }}>
    <{{ $heading }} class="mx-auto max-w-2xl text-h3">{{ $title }}</{{ $heading }}>
    @if($body)
        <p class="mx-auto mt-3 max-w-xl text-[var(--muted)]">{{ $body }}</p>
    @endif
    {{ $slot }}
    @if(($cta && $href) || ($secondaryCta && $secondaryHref))
        <div class="btns mt-6 justify-center">
            @if($cta && $href)<x-ui.button :href="$href">{{ $cta }}</x-ui.button>@endif
            @if($secondaryCta && $secondaryHref)<x-ui.button variant="secondary" :href="$secondaryHref">{{ $secondaryCta }}</x-ui.button>@endif
        </div>
    @endif
</div>
