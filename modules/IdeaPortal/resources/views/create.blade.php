{{-- /submit-an-idea and /bn/submit-an-idea: the 8-screen Real-Problem form (spec §5). Ships in EN and BN at launch. --}}
@php
    $t = 'ideaportal::ideas.submit.';
    $bn = app()->getLocale() === 'bn';
    $maxMb = (int) round($files['max_kb'] / 1024);
    $accept = collect($files['mimes'])->map(fn ($m) => '.'.$m)->implode(',');
    $judge = \Illuminate\Support\Facades\Route::has('ideas.how-we-judge') ? route('ideas.how-we-judge') : url('/ideas/how-we-judge');
    $agreementUrl = \Illuminate\Support\Facades\Route::has('legal.show') ? route('legal.show', 'contributor-agreement') : url('/legal/contributor-agreement');
    $steps = ['problem', 'owner', 'evidence', 'idea', 'pays', 'implementer', 'cost', 'you'];
@endphp
<x-layouts.public
    :title="__($t.'meta_title')"
    :description="__($t.'meta_description')"
    :alternates="['en' => route('ideas.create'), 'bn' => route('bn.ideas.create')]">

    <x-ui.page-hero :eyebrow="__($t.'eyebrow')" :title="__($t.'title')" :lead="__($t.'lead')">
        <p class="mt-4"><a href="{{ $judge }}" class="link inline-flex min-h-11 items-center gap-1">{{ __($t.'judge_link') }} <span aria-hidden="true">→</span></a></p>
    </x-ui.page-hero>

    <x-ui.section tone="mist" id="submit-form">
        <div class="mx-auto max-w-2xl">
            <x-flash class="mb-6" />

            @unless($open)
                <x-ui.empty-state :title="__($t.'closed_title')" :body="__($t.'closed_body')" heading="h2" />
            @else
                <div class="card p-6 md:p-10">
                    <x-form.errors-summary class="mb-8" />

                    <x-ui.step-form :action="localized_route('ideas.store')" :total="count($steps)" :label="__($t.'form_label')" :submit="__($t.'submit')" :files="true" data-guard>
                        <x-honeypot />

                        @foreach($steps as $i => $step)
                            <fieldset data-step class="space-y-6">
                                <legend class="w-full">
                                    <span class="micro" lang="en">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) count($steps), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="mt-2 block text-h3 text-[var(--heading)]">{{ __($t.'steps.'.$step.'.title') }}</span>
                                    <span class="mt-2 block text-small text-[var(--muted)]">{{ __($t.'steps.'.$step.'.hint') }}</span>
                                </legend>

                                @switch($step)
                                    @case('problem')
                                        <x-form.textarea name="problem" :label="__($t.'fields.problem')" rows="6" maxlength="2000" minlength="20" required />
                                        @break
                                    @case('owner')
                                        <x-form.textarea name="problem_owner" :label="__($t.'fields.problem_owner')" rows="4" maxlength="1000" required />
                                        @break
                                    @case('evidence')
                                        <x-form.textarea name="evidence" :label="__($t.'fields.evidence')" rows="5" maxlength="2000" required />
                                        <div>
                                            <x-form.label for="f_files" :optional="false">{{ __($t.'fields.files') }}</x-form.label>
                                            <p id="f_files_hint" class="mt-1 text-small field-hint">{{ __($t.'fields.files_hint', ['count' => $files['max'], 'mb' => $maxMb]) }}</p>
                                            <input type="file" id="f_files" name="files[]" multiple accept="{{ $accept }}" aria-describedby="f_files_hint" class="field-control mt-2">
                                            <x-form.error for="files" />
                                            @foreach($errors->get('files.*') as $messages)
                                                @foreach($messages as $message)
                                                    <p class="mt-2 text-small font-semibold text-[var(--heading)]" role="alert">{{ $message }}</p>
                                                @endforeach
                                            @endforeach
                                        </div>
                                        @break
                                    @case('idea')
                                        <x-form.input name="title" :label="__($t.'fields.title')" maxlength="120" required />
                                        <x-form.textarea name="solution" :label="__($t.'fields.solution')" rows="6" maxlength="2000" minlength="20" required />
                                        <x-form.select name="sector" :label="__($t.'fields.sector')" :options="$sectors" :placeholder="__($t.'fields.sector_placeholder')" />
                                        @break
                                    @case('pays')
                                        <x-form.textarea name="who_pays" :label="__($t.'fields.who_pays')" rows="4" maxlength="1000" required />
                                        @break
                                    @case('implementer')
                                        <x-form.textarea name="implementer" :label="__($t.'fields.implementer')" rows="4" maxlength="1000" required />
                                        @break
                                    @case('cost')
                                        <x-form.input name="cost_to_try" :label="__($t.'fields.cost_to_try')" maxlength="255" required />
                                        @break
                                    @case('you')
                                        <x-form.input name="lead_name" :label="__($t.'fields.lead_name')" maxlength="120" autocomplete="name" required />
                                        <x-form.input name="lead_email" type="email" :label="__($t.'fields.lead_email')" :hint="__($t.'fields.lead_email_hint')" maxlength="255" autocomplete="email" required />
                                        <x-form.input name="institution" :label="__($t.'fields.institution')" maxlength="160" autocomplete="organization" required />
                                        <div>
                                            <x-form.checkbox name="consent_to_publish">{{ __($t.'fields.consent_to_publish') }}</x-form.checkbox>
                                            <p class="mt-1 pl-8 text-small field-hint">{{ __($t.'fields.consent_hint') }}</p>
                                        </div>
                                        <x-form.checkbox name="agreement" required>
                                            {!! __($t.'fields.agreement', ['link' => '<a href="'.e($agreementUrl).'" class="link" target="_blank" rel="noopener">'.e(__($t.'fields.agreement_link')).'</a>']) !!}
                                        </x-form.checkbox>
                                        <x-turnstile />
                                        @break
                                @endswitch
                            </fieldset>
                        @endforeach

                        <x-slot:footer>
                            <p class="flex items-center gap-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M9 15.5l2 2 4-4"/></svg>
                                {{ __($t.'reassure') }}
                            </p>
                        </x-slot:footer>
                    </x-ui.step-form>
                </div>
            @endunless
        </div>
    </x-ui.section>
</x-layouts.public>
