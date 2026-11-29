{{-- /talent/join and /bn/talent/join. Copy: applications::talent (bn marked [needs editor]). --}}
@php
    $t = fn ($key, $r = []) => __('applications::talent.'.$key, $r);
    $reference = session('talent_reference');
    $availability = __('applications::talent.form.availability');
    $talentIndex = localized_route('talent.index');
@endphp
<x-layouts.public :title="$t('meta.title')" :description="$t('meta.description')">
    <x-ui.page-hero
        :eyebrow="$t('hero.eyebrow')"
        :title="$t('hero.title')"
        :lead="$t('hero.lead')"
        :ctas="[['label' => $t('hero.apply'), 'href' => '#apply']]" />

    <x-ui.section tone="mist" id="how" :eyebrow="$t('how.eyebrow')" :title="$t('how.title')">
        <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(__('applications::talent.how.steps') as $i => [$step, $body])
                <li class="card p-6">
                    <p class="font-mono text-xs uppercase tracking-wider text-[var(--muted)]">{{ sprintf('%02d / %02d', $i + 1, 4) }}</p>
                    <h3 class="mt-3 text-h3">{{ $step }}</h3>
                    <p class="mt-2 text-[var(--muted)]">{{ $body }}</p>
                </li>
            @endforeach
        </ol>
        <div class="mt-8 max-w-2xl">
            <h3 class="text-h3">{{ $t('how.pay_title') }}</h3>
            <p class="mt-2 text-[var(--muted)]">{{ $t('how.pay_body') }}</p>
        </div>
    </x-ui.section>

    <x-ui.section id="apply" :eyebrow="$t('form.eyebrow')" :title="$t('form.title')">
        <div class="max-w-2xl">
            @if($reference)
                <div class="card p-8" role="status" tabindex="-1" id="form-success">
                    <h3 class="text-h3">{{ $t('success.title') }}</h3>
                    <p class="mt-3 text-[var(--muted)]">{{ $t('success.body', ['reference' => $reference]) }}</p>
                    <div class="mt-6">
                        <x-ui.button :href="$talentIndex" variant="secondary">{{ $t('success.back') }}</x-ui.button>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ localized_route('talent.join.store') }}" novalidate data-guard class="card p-6 sm:p-10">
                    @csrf
                    <x-honeypot />
                    <x-form.errors-summary class="mb-8" />
                    <p class="text-sm text-[var(--muted)]">{{ $t('form.required_note') }}</p>

                    <div class="mt-8 grid gap-6 sm:grid-cols-2">
                        <x-form.input name="name" :label="$t('form.labels.name')" required autocomplete="name" maxlength="120" />
                        <x-form.input name="email" type="email" :label="$t('form.labels.email')" required autocomplete="email" maxlength="255" />
                        <x-form.input name="institution" :label="$t('form.labels.institution')" required autocomplete="organization" maxlength="160" class="sm:col-span-2" />
                        <x-form.input name="discipline" :label="$t('form.labels.discipline')" :hint="$t('form.hints.discipline')" required maxlength="120" class="sm:col-span-2" />
                        <x-form.textarea name="skills" :label="$t('form.labels.skills')" :hint="$t('form.hints.skills')" required rows="3" maxlength="1000" class="sm:col-span-2" />
                        <x-form.textarea name="portfolio" :label="$t('form.labels.portfolio')" :hint="$t('form.hints.portfolio')" rows="3" maxlength="3000" class="sm:col-span-2" />
                        <x-form.select name="availability" :label="$t('form.labels.availability')" :options="$availability" required class="sm:col-span-2 sm:max-w-sm" />
                    </div>

                    <div class="mt-8 space-y-4">
                        <x-form.checkbox name="photo_consent">{{ $t('form.photo_consent') }}</x-form.checkbox>
                        <x-form.checkbox name="consent" required>{{ $t('form.consent') }}</x-form.checkbox>
                    </div>

                    <x-turnstile class="mt-6" />

                    <div class="mt-8">
                        <x-ui.button type="submit" size="lg">{{ $t('form.submit') }}</x-ui.button>
                    </div>
                </form>
            @endif
        </div>
    </x-ui.section>
</x-layouts.public>
