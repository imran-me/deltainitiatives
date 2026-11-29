{{-- /impact (WP6). Data: $cases (CaseStudy, EON first), $board (stage => [label, cases, outcomes]), $hasRows. Real rows only. --}}
<x-layouts.public title="Impact" description="Where ideas went. We count outcomes, not applause.">

    <x-ui.page-hero eyebrow="Impact" title="Where ideas went." lead="We count outcomes, not applause." />

    @if($cases->isNotEmpty())
        <x-ui.section tone="mist" id="cases" eyebrow="Cases" title="Proof so far">
            <div class="grid gap-6">
                @foreach($cases as $case)
                    <x-ui.case-card :case="$case" :number="$loop->iteration" :wide="$loop->first" />
                @endforeach
            </div>
        </x-ui.section>
    @endif

    <x-ui.section id="pipeline" eyebrow="Pipeline" title="From pitch to implemented">
        @if($hasRows)
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                @foreach($board as $stage => $column)
                    <section aria-labelledby="col-{{ $stage }}" class="rounded-card border border-[var(--border)] bg-[var(--surface-alt)] p-4">
                        <h3 id="col-{{ $stage }}" class="micro">{{ $column['label'] }} <span lang="en">({{ $column['cases']->count() + $column['outcomes']->count() }})</span></h3>
                        <ul class="mt-4 grid gap-3" role="list">
                            @foreach($column['cases'] as $case)
                                <li class="card p-4">
                                    <a href="{{ route('impact.show', $case->slug) }}" class="font-semibold text-[var(--heading)] hover:underline">{{ $case->title() }}</a>
                                    @if($case->outcome())<p class="mt-1 text-small text-[var(--muted)]">{{ $case->outcome() }}</p>@endif
                                </li>
                            @endforeach
                            @foreach($column['outcomes'] as $outcome)
                                <li class="card p-4">
                                    <p class="font-semibold text-[var(--heading)]">{{ $outcome->submission?->title ?? 'Idea' }}</p>
                                    <p class="mt-1 text-small">{{ $outcome->typeLabel() }} {{ $outcome->counterparty }}</p>
                                    @if($outcome->date)<p class="micro mt-1" lang="en">{{ $outcome->date->format('d M Y') }}</p>@endif
                                    @if($outcome->evidence_url)<a href="{{ $outcome->evidence_url }}" class="link mt-2 inline-block text-small" rel="noopener" target="_blank">Evidence <span aria-hidden="true">→</span></a>@endif
                                </li>
                            @endforeach
                        </ul>
                        @if($column['cases']->isEmpty() && $column['outcomes']->isEmpty())
                            <p class="mt-4 text-small text-[var(--muted)]">Nothing here yet.</p>
                        @endif
                    </section>
                @endforeach
            </div>
        @else
            <x-ui.empty-state title="The first outcomes are on their way." body="We add a row only when something real happens: a pitch, a pilot, a build." cta="Submit an idea" :href="url('/submit-an-idea')" />
        @endif
    </x-ui.section>

    <x-ui.split-cta />
</x-layouts.public>
