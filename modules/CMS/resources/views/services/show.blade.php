{{-- /services/{slug} (WP6). Data: $service (CMS Service), $others (Service collection), $eon (CaseStudy|null, proof when relevant). --}}
@php
    $deliverables = $service->deliverableList();
    $engagements = $service->engagementOptions();
    $process = ['Discover', 'Develop', 'Validate', 'Deliver', 'Run & improve'];
@endphp
<x-layouts.public :title="$service->title().' | Delta Build'" :description="$service->outcome()">

    <x-ui.page-hero
        eyebrow="Delta Build"
        :title="$service->title()"
        :lead="$service->outcome().' Delivered by Delta talent, managed by Delta.'"
        :ctas="[['label' => 'Get a fixed quote', 'href' => route('hire', ['service' => $service->slug])], ['label' => 'All services', 'href' => route('services.index'), 'variant' => 'secondary']]" />

    @if($deliverables)
        <x-ui.section tone="mist" id="deliverables" eyebrow="Deliverables" title="What you get">
            <ol class="folders" role="list" data-folders>
                @foreach($deliverables as $item)
                    <x-ui.folder :title="$item" :number="$loop->iteration" :total="$loop->count" data-reveal />
                @endforeach
            </ol>
            {{-- Visual instruction only: the pages are always in the list for screen readers. --}}
            <p class="folders-hint" aria-hidden="true">
                <span class="folders-hint-point">Point at a folder to open it.</span>
                <span class="folders-hint-tap">Tap a folder to open it.</span>
                <span class="folders-hint-swipe">Swipe for more.</span>
            </p>
        </x-ui.section>
    @endif

    <x-ui.section id="process" eyebrow="Process" title="How it runs">
        <x-ui.stepper :steps="$process" label="Delta Build process" />
    </x-ui.section>

    @if($engagements)
        <x-ui.section tone="mist" id="engagement" eyebrow="Engagement" title="Ways to work with us">
            <div class="flex flex-wrap gap-3">
                @foreach($engagements as $label)
                    <x-ui.chip tone="green">{{ $label }}</x-ui.chip>
                @endforeach
            </div>
        </x-ui.section>
    @endif

    @if($eon)
        <x-ui.section id="proof" eyebrow="Proof" title="Built by Delta">
            <x-ui.case-card :case="$eon" :number="1" :wide="true" />
        </x-ui.section>
    @endif

    <x-ui.section tone="navy" id="quote" title="Get a fixed quote" lead="Tell us what you need. We will reply with a team and a price.">
        <x-ui.button :href="route('hire', ['service' => $service->slug])">Get a fixed quote</x-ui.button>
    </x-ui.section>

    @if($others->isNotEmpty())
        <x-ui.section id="more" eyebrow="More" title="Other service lines">
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($others as $other)
                    <x-ui.service-tile :service="$other" />
                @endforeach
            </div>
        </x-ui.section>
    @endif
</x-layouts.public>
