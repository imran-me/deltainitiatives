{{-- /services (WP6). Data: $services (CMS Service, visible), $eon (CaseStudy|null), $marketplaces (label => url, only configured). --}}
@php
    $process = [
        ['label' => 'Discover', 'caption' => 'We map the real workflow and who pays.'],
        ['label' => 'Develop', 'caption' => 'A vetted student team builds it.'],
        ['label' => 'Validate', 'caption' => 'Delta checks quality before you see it.'],
        ['label' => 'Deliver', 'caption' => 'Handover with code, notes and training.'],
        ['label' => 'Run & improve', 'caption' => 'Support and changes as you grow.'],
    ];
    $engagements = [
        ['Fixed project', 'One scope, one fixed quote, one delivery date.'],
        ['Monthly retainer', 'A managed team that keeps building and supporting.'],
        ['Research assistantship', 'Paid student researchers for a defined study.'],
    ];
@endphp
<x-layouts.public
    title="Services: Delta Build"
    description="Delta Build: vetted student teams, managed by Delta. One contract, one point of contact, and work we stand behind.">

    <x-ui.page-hero
        eyebrow="Delta Build"
        title="Delta Build: one studio, many hands."
        lead="Vetted student teams, managed by Delta. You get one contract, one point of contact, and work we stand behind."
        :ctas="[['label' => 'Get a fixed quote', 'href' => route('hire')], ['label' => 'Join as talent', 'href' => url('/talent/join'), 'variant' => 'secondary']]" />

    <x-ui.section tone="mist" id="lines" eyebrow="Service lines" title="What we build">
        @if($services->isNotEmpty())
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($services as $service)
                    <x-ui.service-tile :service="$service" data-reveal />
                @endforeach
            </div>
        @else
            <x-ui.empty-state title="Our service lines are being set up." body="Tell us what you need and we will reply with a team and a fixed quote." cta="Get a fixed quote" :href="route('hire')" />
        @endif
    </x-ui.section>

    <x-ui.section id="process" eyebrow="Process" title="How a project runs">
        <x-ui.stepper :steps="$process" label="Delta Build process" />
    </x-ui.section>

    <x-ui.section tone="mist" id="engagement" eyebrow="Engagement" title="Three ways to work with us">
        <ul class="grid gap-6 md:grid-cols-3" role="list">
            @foreach($engagements as [$name, $line])
                <li class="card p-6" data-reveal>
                    <h3 class="text-h3">{{ $name }}</h3>
                    <p class="mt-2">{{ $line }}</p>
                </li>
            @endforeach
        </ul>
    </x-ui.section>

    @if($eon)
        <x-ui.section id="proof" eyebrow="Proof" title="Built by Delta">
            <x-ui.case-card :case="$eon" :number="1" :wide="true" />
        </x-ui.section>
    @endif

    <x-ui.section tone="navy" id="quote" title="Tell us what you need" lead="We will reply with a team and a fixed quote.">
        <div class="btns">
            <x-ui.button :href="route('hire')">Get a fixed quote</x-ui.button>
        </div>
        @if($marketplaces)
            <p class="micro mt-8">Also on
                @foreach($marketplaces as $label => $href)<a href="{{ $href }}" class="underline underline-offset-4" rel="noopener" target="_blank">{{ $label }}</a>@unless($loop->last) · @endunless @endforeach
                as Delta Initiatives</p>
        @endif
    </x-ui.section>
</x-layouts.public>
