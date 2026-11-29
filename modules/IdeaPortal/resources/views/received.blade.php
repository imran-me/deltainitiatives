{{-- /submit-an-idea/received (+ /bn): the receipt, shown once after submitting. Never says "protected". --}}
@php
    $t = 'ideaportal::ideas.received.';
    $time = dhaka_time(\Illuminate\Support\Carbon::parse($receipt['submitted_at']), 'j M Y, g:i:s A');
    $fp = (string) ($receipt['fingerprint'] ?? '');
    $fpShort = $fp !== '' ? substr($fp, 0, 12).'…'.substr($fp, -6) : null;
    $judge = \Illuminate\Support\Facades\Route::has('ideas.how-we-judge') ? route('ideas.how-we-judge') : url('/ideas/how-we-judge');
@endphp
<x-layouts.public :title="__($t.'meta_title')" :noindex="true">
    <x-ui.page-hero :eyebrow="__($t.'eyebrow')" :title="__($t.'title')">
        <p class="lead mt-6">{{ __($t.'lead', ['code' => '']) }}<span class="font-mono font-semibold text-[var(--heading)]" lang="en">{{ $receipt['code'] }}</span></p>
    </x-ui.page-hero>

    <x-ui.section tone="mist">
        <div class="mx-auto max-w-2xl">
            <div class="card p-6 md:p-10" role="status">
                <dl class="divide-y divide-[var(--border)] text-small">
                    <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr]">
                        <dt class="micro">{{ __($t.'idea') }}</dt>
                        <dd class="font-semibold text-[var(--heading)]">{{ $receipt['title'] }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr]">
                        <dt class="micro">{{ __('ideaportal::ideas.verify.code') }}</dt>
                        <dd class="font-mono text-[var(--heading)]" lang="en">{{ $receipt['code'] }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr]">
                        <dt class="micro">{{ __($t.'recorded') }}</dt>
                        <dd class="font-mono text-[var(--heading)]" lang="en"><time datetime="{{ $receipt['submitted_at'] }}">{{ $time }}</time></dd>
                    </div>
                    @if($fpShort)
                        <div class="grid gap-1 py-3 sm:grid-cols-[10rem_1fr]">
                            <dt class="micro">{{ __($t.'fingerprint') }}</dt>
                            <dd class="break-all font-mono text-[var(--heading)]" lang="en" title="{{ $fp }}">{{ $fpShort }}</dd>
                        </div>
                    @endif
                </dl>

                @if(! empty($receipt['email']))
                    <p class="mt-6">{{ __($t.'email_sent', ['email' => $receipt['email']]) }}</p>
                @endif
                <p class="mt-3">{{ $replyDays > 0 ? __($t.'reply_days', ['days' => $replyDays]) : __($t.'reply_generic') }}</p>
                {{-- OWNER: "Share your credit page" appears on the public idea page once the idea is published (spec §5). --}}
                <p class="mt-6 text-small text-[var(--muted)]">{{ __($t.'what_is') }}</p>

                <div class="btns mt-8">
                    <x-ui.button :href="localized_route('ideas.verify')">{{ __($t.'verify') }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="localized_route('ideas.create')">{{ __($t.'another') }}</x-ui.button>
                </div>
                <p class="mt-6"><a href="{{ $judge }}" class="link">{{ __($t.'judge') }} <span aria-hidden="true">→</span></a></p>
            </div>
        </div>
    </x-ui.section>
</x-layouts.public>
