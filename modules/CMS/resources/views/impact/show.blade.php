{{-- /impact/{slug} (WP6). Data: $case (CaseStudy). Problem, what was built, who, outcome, evidence, dates. --}}
@php
    $evidence = collect($case->evidence ?? [])->filter(fn ($e) => filled($e['url'] ?? null));
    $stageLabel = $case->stage ? (\Modules\CMS\Http\Controllers\BuildController::BOARD[$case->stage][0] ?? ucfirst(str_replace('_', ' ', $case->stage))) : null;
@endphp
<x-layouts.public :title="$case->title()" :description="$case->summary() ?? $case->outcome()">

    <x-ui.page-hero eyebrow="Case" :title="$case->title()" :lead="$case->summary()">
        @if($case->outcome())
            <div class="mt-6"><x-ui.chip tone="green" :mono="true" class="whitespace-normal">{{ $case->outcome() }}</x-ui.chip></div>
        @endif
    </x-ui.page-hero>

    <x-ui.section tone="mist" id="facts" eyebrow="Record" title="The facts">
        <dl class="grid gap-6 sm:grid-cols-2">
            @if($stageLabel)
                <div class="card p-5"><dt class="micro">Stage</dt><dd class="mt-2 font-semibold text-[var(--heading)]">{{ $stageLabel }}</dd></div>
            @endif
            @if($case->partner)
                <div class="card p-5"><dt class="micro">With</dt><dd class="mt-2 font-semibold text-[var(--heading)]">{{ $case->partner->name }}</dd></div>
            @endif
            @if($case->started_on)
                <div class="card p-5"><dt class="micro">Started</dt><dd class="mt-2 font-mono" lang="en">{{ $case->started_on->format('d M Y') }}</dd></div>
            @endif
            @if($case->outcome_on)
                <div class="card p-5"><dt class="micro">Outcome date</dt><dd class="mt-2 font-mono" lang="en">{{ $case->outcome_on->format('d M Y') }}</dd></div>
            @endif
        </dl>
        @if($evidence->isNotEmpty())
            <h3 class="mt-10 text-h3">Evidence</h3>
            <ul class="mt-4 grid gap-2" role="list">
                @foreach($evidence as $e)
                    <li><a href="{{ $e['url'] }}" class="link">{{ $e['label'] ?? $e['url'] }} <span aria-hidden="true">→</span></a></li>
                @endforeach
            </ul>
        @endif
    </x-ui.section>

    <x-ui.section tone="navy" id="next" title="Have a problem like this?" lead="Tell us what you need. We will reply with a team and a fixed quote.">
        <div class="btns">
            <x-ui.button :href="route('hire')">Get a fixed quote</x-ui.button>
            <x-ui.button variant="text" :href="route('impact')">All impact</x-ui.button>
        </div>
    </x-ui.section>
</x-layouts.public>
