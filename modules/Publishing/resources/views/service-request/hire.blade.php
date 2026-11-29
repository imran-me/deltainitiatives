{{-- /hire (WP6). Data: $serviceOptions (slug => title), $preselect (slug|null), $talent (Talent|null, WP5), $marketplaces. Posts to hire.store. --}}
@php
    $engagements = \Modules\Publishing\Models\ServiceRequest::ENGAGEMENT_TYPES;
    $budgets = \Modules\Publishing\Models\ServiceRequest::BUDGET_BANDS;
    $talentName = $talent ? (data_get($talent, 'name_en') ?: data_get($talent, 'name')) : null;
@endphp
<x-layouts.public title="Hire a team" description="Tell us what you need. We'll reply with a team and a fixed quote. Vetted student talent, hired through Delta as a company.">

    <x-ui.page-hero
        eyebrow="Hire"
        title="Tell us what you need."
        lead="We'll reply with a team and a fixed quote. One contract with Delta, managed delivery." />

    <x-ui.section tone="mist" id="hire-form">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <p class="micro">How it works</p>
                <ol class="mt-4 grid gap-4" role="list">
                    @foreach(['You tell us the job.', 'We pick a vetted team.', 'You get one fixed quote.', 'Delta manages delivery.'] as $line)
                        <li class="flex gap-3"><span class="micro" lang="en">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $line }}</span></li>
                    @endforeach
                </ol>
                <p class="mt-8 text-small text-[var(--muted)]">Coming next: hire a dedicated team monthly.</p>
                @if($marketplaces)
                    <p class="micro mt-4">Also on
                        @foreach($marketplaces as $label => $href)<a href="{{ $href }}" class="underline underline-offset-4" rel="noopener" target="_blank">{{ $label }}</a>@unless($loop->last) · @endunless @endforeach
                        as a company</p>
                @endif
            </div>

            <div class="card p-6 sm:p-9 lg:col-span-8">
                <x-flash class="mb-6" />
                <form method="POST" action="{{ route('hire.store') }}" class="space-y-6" data-guard novalidate>
                    @csrf
                    <x-honeypot />
                    <x-form.errors-summary />

                    @if($talent)
                        <input type="hidden" name="talent" value="{{ data_get($talent, 'slug') }}">
                        <p class="rounded-card border border-[var(--border)] bg-[var(--surface-alt)] p-4 text-small">Talent requested: <strong>{{ $talentName }}</strong>. Delta is the contract party.</p>
                    @endif

                    <x-form.textarea name="message" label="What do you need?" required rows="5" maxlength="3000" hint="The problem, who will use it, anything you already have." />

                    <div class="grid gap-6 sm:grid-cols-2">
                        <x-form.select name="service" label="Service line" :options="$serviceOptions" placeholder="Not sure yet" :value="$preselect" />
                        <x-form.select name="engagement_type" label="Engagement" :options="$engagements" placeholder="Choose one" required />
                        <x-form.select name="budget_band" label="Budget" :options="$budgets" placeholder="Choose one" value="on_request" />
                        <x-form.input name="timeline" label="Timeline" maxlength="120" hint="For example: live by March." />
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <x-form.input name="name" label="Your name" required autocomplete="name" maxlength="120" />
                        <x-form.input name="organization" label="Organisation" autocomplete="organization" maxlength="160" />
                        <x-form.input name="email" type="email" label="Email" required autocomplete="email" maxlength="255" />
                        <x-form.input name="phone" type="tel" label="Phone" autocomplete="tel" maxlength="40" />
                    </div>

                    <x-form.checkbox name="consent" required>
                        Delta Initiatives may use these details to reply to my request, as described in the <a href="{{ route('legal.show', 'privacy') }}" class="link">Privacy Policy</a>.
                    </x-form.checkbox>

                    <x-turnstile />

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-small text-[var(--muted)]">{{ __('core::ui.forms.required_note') }}</p>
                        <x-ui.button data-loading-text="{{ __('core::ui.forms.sending') }}">Get a fixed quote</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    </x-ui.section>
</x-layouts.public>
