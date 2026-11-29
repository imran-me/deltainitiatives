{{--
    <x-ui.trust-band />
    No props. Thin mist band: lock-check icon · receipt line · link to /verify.
    The only Idea Ledger mention on the home page. Never says "protected".
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $verify = \Illuminate\Support\Facades\Route::has('bn.ideas.verify') && $bn ? route('bn.ideas.verify') : (\Illuminate\Support\Facades\Route::has('ideas.verify') ? route('ideas.verify') : url('/verify'));
@endphp
<div {{ $attributes->merge(['class' => 'tone-mist border-y border-[var(--border)]']) }}>
    <div class="wrap flex flex-col gap-3 py-5 sm:flex-row sm:items-center sm:gap-4">
        <svg class="shrink-0 text-[var(--heading)]" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M9 15.5l2 2 4-4"/></svg>
        <p class="text-[var(--heading)]">
            {{ $bn ? 'আপনার জমা দেওয়া প্রতিটি আইডিয়ার জন্য আপনার নামে একটি তারিখসহ রসিদ পাবেন।' : 'Every idea you submit gets a dated receipt in your name.' }}
            <a href="{{ $verify }}" class="link whitespace-nowrap">{{ $bn ? 'যেকোনো রসিদ যাচাই করুন' : 'Check any receipt' }} <span aria-hidden="true">→</span></a>
        </p>
    </div>
</div>
