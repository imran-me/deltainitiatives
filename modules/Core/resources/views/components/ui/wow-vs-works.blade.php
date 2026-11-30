{{--
    <x-ui.wow-vs-works :link="true" />
    Props: link (bool, default true: shows "See how we judge →"; set false on /ideas/how-we-judge itself), heading (tag for the closing line, default p).
    Two columns: SOUNDS WOW (muted) vs WORKS (green left rule). Used on home + /ideas/how-we-judge.
    OWNER: confirm the traffic-camera wording and source (spec §10.2). No claim that Delta was involved.
--}}
@props(['link' => true])
@php
    $bn = app()->getLocale() === 'bn';
    $judge = \Illuminate\Support\Facades\Route::has('ideas.how-we-judge') ? route('ideas.how-we-judge') : url('/ideas/how-we-judge');
    $whoPays = $bn ? 'কে টাকা দেবে?' : 'Who pays?';
    $whoBuilds = $bn ? 'কে বানাবে?' : 'Who builds it?';
@endphp
<div {{ $attributes }}>
    <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded-card border border-[var(--border)] bg-[var(--quiet-surface)] p-6 md:p-8">
            <p class="micro text-[var(--quiet)]">{{ $bn ? 'শুনতে চমকপ্রদ' : 'Sounds wow' }}</p>
            <p class="mt-4 text-h3 text-[var(--quiet)]">{{ $bn ? 'মহাকাশের জন্য সানস্ক্রিন।' : 'Sunscreen for outer space.' }}</p>
            <dl class="mt-5 space-y-2 text-small text-[var(--quiet)]">
                <div class="flex gap-2"><dt>{{ $whoPays }}</dt><dd>—</dd></div>
                <div class="flex gap-2"><dt>{{ $whoBuilds }}</dt><dd>—</dd></div>
            </dl>
            <p class="mt-5 text-[var(--quiet)]">{{ $bn ? 'দারুণ শিরোনাম। বাজার নেই।' : 'Great headline. No market.' }}</p>
        </div>
        <div class="rounded-card border border-[var(--border)] border-l-[3px] border-l-[var(--proof-rule)] bg-[var(--surface)] p-6 shadow-rest md:p-8">
            <p class="micro text-[var(--proof-label)]">{{ $bn ? 'কাজ করে' : 'Works' }}</p>
            <p class="mt-4 text-h3">{{ $bn ? 'ঢাকার ট্রাফিকের জন্য এআই ক্যামেরা।' : 'AI cameras for Dhaka traffic.' }}</p>
            <dl class="mt-5 space-y-2 text-small">
                <div class="flex gap-2"><dt class="text-[var(--muted)]">{{ $whoPays }}</dt><dd class="font-semibold text-[var(--heading)]">{{ $bn ? 'নগর কর্তৃপক্ষ' : 'The city' }}</dd></div>
                <div class="flex gap-2"><dt class="text-[var(--muted)]">{{ $whoBuilds }}</dt><dd class="font-semibold text-[var(--heading)]">{{ $bn ? 'ট্রাফিক কর্তৃপক্ষ' : 'Traffic authority' }}</dd></div>
            </dl>
            <p class="mt-5">{{ $bn ? 'চমকহীন। এখন শহরজুড়ে চালু হচ্ছে।' : 'Not glamorous. Now rolling out across the city.' }}</p>
        </div>
    </div>
    <div class="mt-10 text-center">
        <p class="text-h3">{{ $bn ? 'আমরা দ্বিতীয় ধরনটি খুঁজি।' : 'We look for the second kind.' }}</p>
        @if($link)
            <a href="{{ $judge }}" class="link mt-1 inline-flex min-h-11 items-center gap-1">{{ $bn ? 'আমরা কীভাবে যাচাই করি' : 'See how we judge' }} <span aria-hidden="true">→</span></a>
        @endif
    </div>
</div>
