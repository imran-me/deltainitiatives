{{-- /verify and /bn/verify: check a receipt by Idea ID (+ optional fingerprint). Legal footnote is required (spec §5). --}}
@php
    $t = 'ideaportal::ideas.verify.';
    $ownership = url((app()->getLocale() === 'bn' ? '/bn' : '').'/about/idea-ownership');
@endphp
<x-layouts.public
    :title="__($t.'meta_title')"
    :description="__($t.'meta_description')"
    :alternates="['en' => route('ideas.verify'), 'bn' => route('bn.ideas.verify')]">

    <x-ui.page-hero :eyebrow="__($t.'eyebrow')" :title="__($t.'title')" :lead="__($t.'lead')" />

    <x-ui.section tone="mist">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                @if($result)
                    <div class="card mb-8 border-l-[3px] p-6 {{ ($result['found'] ?? false) && ($result['match'] ?? null) !== false ? 'border-l-[var(--proof-rule)]' : 'border-l-signal' }}" role="status" aria-live="polite">
                        @if(! ($result['found'] ?? false))
                            <p class="font-bold text-[var(--heading)]">{{ __($t.'not_found') }}</p>
                            <p class="mt-1 text-small">{{ __($t.'not_found_text') }}</p>
                        @elseif(! empty($result['private']))
                            <p class="font-bold text-[var(--heading)]">{{ ($result['match'] ?? null) === false ? __($t.'no_match') : __($t.'private') }}</p>
                            <p class="micro mt-2" lang="en">{{ $result['code'] }}</p>
                        @else
                            <p class="font-bold text-[var(--heading)]">{{ __($t.'found', ['code' => '']) }}<span class="font-mono" lang="en">{{ $result['code'] }}</span></p>
                            <dl class="mt-4 divide-y divide-[var(--border)] text-small">
                                @if(! empty($result['title']))
                                    <div class="grid gap-1 py-2 sm:grid-cols-[8rem_1fr]"><dt class="micro">{{ __($t.'title_label') }}</dt><dd class="font-semibold text-[var(--heading)]">{{ $result['title'] }}</dd></div>
                                @endif
                                @if(! empty($result['author']))
                                    <div class="grid gap-1 py-2 sm:grid-cols-[8rem_1fr]"><dt class="micro">{{ __($t.'author_label') }}</dt><dd>{{ $result['author'] }}</dd></div>
                                @endif
                                <div class="grid gap-1 py-2 sm:grid-cols-[8rem_1fr]"><dt class="micro">{{ __($t.'date_label') }}</dt><dd class="font-mono" lang="en">{{ $result['time'] }}</dd></div>
                            </dl>
                            @if(($result['match'] ?? null) !== null)
                                <p class="mt-4 flex items-center gap-2 font-semibold text-[var(--heading)]">
                                    <x-ui.chip :tone="$result['match'] ? 'green' : 'signal'">{{ $result['match'] ? __($t.'match') : __($t.'no_match') }}</x-ui.chip>
                                </p>
                            @endif
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ localized_route('ideas.verify.check') }}" class="card space-y-6 p-6 md:p-10" data-guard novalidate>
                    @csrf
                    <x-honeypot />
                    <x-form.errors-summary />
                    <x-form.input name="code" :label="__($t.'code')" :placeholder="__($t.'code_placeholder')" required maxlength="40" autocomplete="off" spellcheck="false" lang="en" class="[&_input]:font-mono [&_input]:uppercase" />
                    <x-form.textarea name="fingerprint" :label="__($t.'fingerprint')" :hint="__($t.'fingerprint_hint')" rows="3" spellcheck="false" lang="en" class="[&_textarea]:font-mono [&_textarea]:text-small" />
                    <x-turnstile />
                    <x-ui.button>{{ __($t.'button') }}</x-ui.button>
                </form>

                <p class="mt-6 text-small text-[var(--muted)]">{{ __($t.'footnote') }}</p>
            </div>

            <aside class="lg:col-span-5">
                <div class="card p-6 md:p-8">
                    <p class="micro">{{ __($t.'eyebrow') }}</p>
                    <h2 class="mt-3 text-h3">{{ __($t.'how_title') }}</h2>
                    <p class="mt-3">{{ __($t.'how_text') }}</p>
                    <p class="mt-4"><a href="{{ $ownership }}" class="link inline-flex min-h-11 items-center gap-1">{{ __($t.'ownership') }} <span aria-hidden="true">→</span></a></p>
                    <p><a href="{{ localized_route('ideas.create') }}" class="link inline-flex min-h-11 items-center gap-1">{{ __('ideaportal::ideas.public.submit') }} <span aria-hidden="true">→</span></a></p>
                </div>
            </aside>
        </div>
    </x-ui.section>
</x-layouts.public>
