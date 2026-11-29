{{-- /ideas/how-we-judge: The Real-Problem Test (spec §5). Five questions × 20 points; wow factor 0. --}}
@php($t = 'ideaportal::ideas.judge.')
<x-layouts.public :title="__($t.'meta_title')" :description="__($t.'meta_description')">
    <x-ui.page-hero :eyebrow="__($t.'eyebrow')" :title="__($t.'title')" :lead="__($t.'lead')" />

    <x-ui.section tone="mist">
        <ol class="mx-auto max-w-3xl divide-y divide-[var(--border)] rounded-card border border-[var(--border)] bg-[var(--surface)]">
            @foreach(__($t.'questions') as $i => $item)
                <li class="flex flex-col gap-2 p-6 sm:flex-row sm:items-start sm:gap-6" data-reveal>
                    <span class="micro shrink-0 pt-1" lang="en">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <div class="flex-1">
                        <h2 class="text-h3">{{ $item['q'] }}</h2>
                        <p class="mt-1 text-[var(--muted)]">{{ $item['a'] }}</p>
                    </div>
                    <x-ui.chip tone="green" :mono="true" class="self-start">{{ __($t.'points') }}</x-ui.chip>
                </li>
            @endforeach
            <li class="flex flex-col gap-2 p-6 sm:flex-row sm:items-center sm:gap-6">
                <span class="micro shrink-0" aria-hidden="true">—</span>
                <p class="flex-1 text-h3 font-extrabold text-[var(--heading)]">{{ __($t.'wow') }}</p>
            </li>
        </ol>
    </x-ui.section>

    <x-ui.section tone="paper" :title="__($t.'compare_title')">
        <x-ui.wow-vs-works :link="false" />
    </x-ui.section>

    <x-ui.section tone="mist" :title="__($t.'cta_title')" align="center">
        <div class="text-center"><x-ui.button :href="localized_route('ideas.create')">{{ __($t.'cta') }}</x-ui.button></div>
    </x-ui.section>
</x-layouts.public>
