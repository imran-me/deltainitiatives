{{-- /services (WP6 + Creative Upgrade "grain by grain"). Data: $services (CMS Service, visible), $eon (CaseStudy|null), $marketplaces (label => url, only configured). --}}
@php
    $process = [
        ['label' => 'Discover', 'caption' => 'We map the real workflow and who pays.'],
        ['label' => 'Develop', 'caption' => 'A vetted student team builds it.'],
        ['label' => 'Validate', 'caption' => 'Delta checks quality before you see it.'],
        ['label' => 'Deliver', 'caption' => 'Handover with code, notes and training.'],
        ['label' => 'Run & improve', 'caption' => 'Support and changes as you grow.'],
    ];
    $engagements = [
        ['A', 'Fixed project', 'One scope, one fixed quote, one delivery date.', 'A clear build with an end date', 'Fixed quote'],
        ['B', 'Monthly retainer', 'A managed team that keeps building and supporting.', 'Ongoing product or support work', 'Monthly, on quote'],
        ['C', 'Research assistantship', 'Paid student researchers for a defined study.', 'Surveys, field work, analysis', 'On quote'],
    ];
    $commitments = [
        ['One contract, one point of contact.', 'You deal with Delta, not with a crowd of freelancers.'],
        ['A fixed quote before work starts.', 'Scope and price are agreed in writing first.'],
        ['Quality checked before you see it.', 'Delta reviews every delivery before handover.'],
        ['Code, notes and training at handover.', 'You own what we build and know how to run it.'],
    ];
@endphp
<x-layouts.public
    title="Services: Delta Build"
    description="Delta Build: vetted student teams, managed by Delta. One contract, one point of contact, and work we stand behind.">

    <x-ui.page-hero
        eyebrow="Delta Build"
        title="Delta Build: one studio, many hands."
        lead="Vetted student teams, managed by Delta. You get one contract, one point of contact, and work we stand behind."
        :ctas="[['label' => 'Get a fixed quote', 'href' => route('hire')], ['label' => 'Join as talent', 'href' => url('/talent/join'), 'variant' => 'secondary']]">
        <x-slot:aside>
            {{-- "One contract, many hands": pure HTML/CSS, no illustration. Hollow = you, solid = Delta, small solids = vetted talent. --}}
            <figure class="mx-auto flex max-w-md flex-col items-center gap-0 text-center sm:flex-row sm:items-start sm:justify-center sm:gap-0" aria-label="You sign one contract with Delta; Delta runs a team of vetted talent">
                <div class="flex flex-col items-center">
                    <span class="block size-14 shadow-[inset_0_0_0_2px_var(--px-off)]"></span>
                    <figcaption class="mt-2 text-sm font-semibold text-[var(--heading)]">You</figcaption>
                </div>
                <div class="flex flex-col items-center px-1 sm:mt-6 sm:w-28">
                    <span class="block h-8 w-px bg-[var(--heading)] sm:h-px sm:w-full"></span>
                    <span class="micro mt-1 whitespace-nowrap px-2">One contract</span>
                </div>
                <div class="flex flex-col items-center">
                    <span class="grid size-20 place-items-center bg-[var(--px-on)]"><span class="grid size-14 place-items-center bg-white"><x-delta-mark loading="lazy" class="size-10 w-auto" /></span></span>
                    <span class="mt-2 text-sm font-semibold text-[var(--heading)]">Delta Initiatives</span>
                </div>
                <div class="flex flex-col items-center px-1 sm:mt-9 sm:w-28">
                    <span class="block h-8 w-0 border-l border-dotted border-[var(--heading)] sm:h-0 sm:w-full sm:border-l-0 sm:border-t-2"></span>
                    <span class="micro mt-1 whitespace-nowrap px-2">Many hands</span>
                </div>
                <div class="flex flex-col items-center">
                    <span class="grid grid-cols-3 gap-1">@for($i = 0; $i < 9; $i++)<i class="block size-4 bg-[var(--px-on)]"></i>@endfor</span>
                    <span class="mt-2 text-sm font-semibold text-[var(--heading)]">Vetted talent</span>
                </div>
            </figure>
        </x-slot:aside>
    </x-ui.page-hero>

    <x-ui.section tone="mist" id="lines" eyebrow="Service lines" title="What we build">
        @if($services->isNotEmpty())
            {{-- Stacked folders that pile up on scroll (same motion as the portfolio Achievements). --}}
            <x-ui.service-stack :services="$services" />
            <p class="micro mt-6">Every line is delivered by Delta talent, managed by Delta.</p>
        @else
            <x-ui.empty-state title="Our service lines are being set up." body="Tell us what you need and we will reply with a team and a fixed quote." cta="Get a fixed quote" :href="route('hire')" />
        @endif
    </x-ui.section>

    <x-ui.section id="process" eyebrow="Process" title="How a project runs">
        <x-ui.stepper :steps="$process" label="Delta Build process" />
    </x-ui.section>

    <x-ui.section tone="mist" id="engagement" eyebrow="Engagement" title="Three ways to work with us">
        <ul class="grid gap-6 md:grid-cols-3" role="list">
            @foreach($engagements as [$letter, $name, $line, $bestFor, $price])
                <li class="card flex flex-col p-6" data-reveal>
                    <span class="grid size-9 place-items-center bg-[var(--px-on)] font-mono text-sm font-bold text-[var(--bg)]">{{ $letter }}</span>
                    <h3 class="mt-4 text-h3">{{ $name }}</h3>
                    <p class="mt-2">{{ $line }}</p>
                    <dl class="mt-auto space-y-2 pt-5 text-sm">
                        <div class="flex items-baseline gap-2"><dt class="flex flex-1 items-baseline gap-2 text-[var(--muted)] after:flex-1 after:border-b-[1.5px] after:border-dotted after:border-[var(--border)]">Best for</dt><dd class="text-right font-semibold text-[var(--heading)]">{{ $bestFor }}</dd></div>
                        <div class="flex items-baseline gap-2"><dt class="flex flex-1 items-baseline gap-2 text-[var(--muted)] after:flex-1 after:border-b-[1.5px] after:border-dotted after:border-[var(--border)]">Price</dt><dd class="text-right font-semibold text-[var(--heading)]">{{ $price }}</dd></div>
                    </dl>
                </li>
            @endforeach
        </ul>
    </x-ui.section>

    <x-ui.section id="company" eyebrow="Why Delta" title="A company, not a freelancer.">
        <ul class="grid gap-x-10 gap-y-6 sm:grid-cols-2" role="list">
            @foreach($commitments as [$head, $body])
                <li class="flex gap-4" data-reveal>
                    <span class="mt-1.5 size-3 shrink-0 bg-[var(--px-on)]" aria-hidden="true"></span>
                    <div><p class="font-bold text-[var(--heading)]">{{ $head }}</p><p class="mt-1 text-[var(--text)]">{{ $body }}</p></div>
                </li>
            @endforeach
        </ul>
    </x-ui.section>

    @if($eon)
        <x-ui.section tone="mist" id="proof" eyebrow="Proof" title="Built by Delta">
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
