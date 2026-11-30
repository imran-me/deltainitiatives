{{-- /impact/eon (WP6). Data: $case (CaseStudy "eon"). Real, already-public facts only. --}}
<x-layouts.public title="EON: an offline AI business assistant" description="EON is an offline, AI-powered BI assistant with an independent reasoning layer. Top 20 finalist at the Bangladesh AI Business Summit 2026. Bangla, English or Banglish."
    :alternates="['en' => route('impact.show', 'eon'), 'bn' => route('bn.eon')]">

    <x-ui.page-hero
        eyebrow="Case 01"
        :title="$case->title()"
        :lead="$case->summary()"
        :ctas="[['label' => 'Join the pilot', 'href' => route('hire', ['service' => 'custom-systems-erp'])], ['label' => 'All impact', 'href' => route('impact'), 'variant' => 'secondary']]">
        @if($case->outcome())
            <div class="mt-6"><x-ui.chip tone="green" :mono="true" class="whitespace-normal">{{ $case->outcome() }}</x-ui.chip></div>
        @endif
    </x-ui.page-hero>

    <x-ui.section tone="mist" id="summit" eyebrow="November 2026" title="Top 20 finalist at the Bangladesh AI Business Summit 2026">
        <p class="max-w-[64ch]">Team EON was selected among the Top 20 finalists and showcased EON at the Bangladesh AI Business Summit 2026 in Dhaka. EON runs offline: its own reasoning layer works without outbound API calls, so business data stays on site.</p>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <figure class="card overflow-hidden">
                <img src="{{ asset('images/eon/eon-summit-booth.webp') }}" width="484" height="364" loading="lazy" decoding="async" class="h-auto w-full" alt="Team EON at its booth at the Bangladesh AI Business Summit 2026">
                <figcaption class="p-4 text-small text-[var(--muted)]">Team EON at the booth, Bangladesh AI Business Summit 2026.</figcaption>
            </figure>
            <figure class="card overflow-hidden">
                <img src="{{ asset('images/eon/eon-summit-demo.webp') }}" width="484" height="364" loading="lazy" decoding="async" class="h-auto w-full" alt="A visitor tries EON on a phone at the summit">
                <figcaption class="p-4 text-small text-[var(--muted)]">A live EON demo at the summit.</figcaption>
            </figure>
        </div>
    </x-ui.section>

    <x-ui.section id="problem" eyebrow="The problem" title="Owners wait for reports">
        <div class="grid gap-6 md:grid-cols-3">
            @foreach([
                ['Data is locked in screens', 'The ERP holds the answer, but only after someone builds the report.'],
                ['Language gets in the way', 'Most tools expect English menus. Owners think and speak in Bangla and Banglish.'],
                ['Numbers without a next step', 'A chart does not say what to do on Monday morning.'],
            ] as [$head, $body])
                <div class="card p-6" data-reveal>
                    <p class="micro" lang="en">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                    <h3 class="mt-3 text-h3">{{ $head }}</h3>
                    <p class="mt-2">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </x-ui.section>

    <x-ui.section tone="mist" id="how" eyebrow="How it works" title="From a question to a confirmed action">
        <x-ui.stepper label="How EON works" :steps="[
            ['label' => 'Ask', 'caption' => 'Voice or text, in Bangla, English or Banglish.'],
            ['label' => 'Understand', 'caption' => 'Which data, which rule, which period.'],
            ['label' => 'Read the ERP', 'caption' => 'Accounts, stock, attendance.'],
            ['label' => 'Answer', 'caption' => 'Numbers, reason, recommended action.'],
        ]" />
        <p class="mt-8 font-semibold text-[var(--heading)]">Nothing is saved or sent without your confirmation.</p>
        <p class="mt-2 text-small text-[var(--muted)]">This describes the design as intended. EON is in the validation stage: Discover and Develop are done, and we are validating with real businesses.</p>
    </x-ui.section>

    <x-ui.section tone="navy" id="pilot" title="Join the pilot" lead="Run EON on your own ERP data with us. Tell us about your business and we reply within three working days.">
        <x-ui.button :href="route('hire', ['service' => 'custom-systems-erp'])">Join the pilot</x-ui.button>
    </x-ui.section>
</x-layouts.public>
