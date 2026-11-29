{{--
    Home hero proof strip: the Real-Problem Test (Creative Upgrade, home #2). Shown only while fewer than 3 real ideas
    are published; the idea-card stack replaces it after that. Questions come from ideaportal::ideas.judge.questions,
    the same source as /ideas/how-we-judge, so the two never drift.
--}}
@php
    $bn = app()->getLocale() === 'bn';
    $t = 'ideaportal::ideas.judge.';
    $questions = array_slice((array) __($t.'questions'), 0, 5);
    $twenty = $bn ? '২০' : '20';
    $judgeUrl = url('/ideas/how-we-judge'); // no /bn version yet
@endphp
<div class="mt-12 md:mt-16" aria-labelledby="rpt-title">
    <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
        <h2 id="rpt-title" class="micro">{{ $bn ? 'রিয়েল-প্রবলেম টেস্ট · পাঁচটি প্রশ্ন, প্রতিটি ২০ নম্বর' : 'The Real-Problem Test · five questions, 20 points each' }}</h2>
        <a href="{{ $judgeUrl }}" class="link inline-flex min-h-11 items-center text-small">{{ $bn ? 'আমরা কীভাবে বিচার করি' : 'See how we judge' }} <span aria-hidden="true" class="ml-1">→</span></a>
    </div>
    <ol class="mt-3 grid divide-y divide-[var(--border)] rounded-card border border-[var(--border)] bg-[var(--surface)] lg:grid-cols-6 lg:divide-x lg:divide-y-0">
        @foreach($questions as $i => $item)
            <li class="flex items-center gap-4 p-4 lg:block lg:p-5">
                <span class="micro shrink-0" lang="en">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <p class="flex-1 text-small font-semibold text-[var(--heading)] lg:mt-3 lg:min-h-[4.5em]">{{ $item['q'] ?? '' }}</p>
                <p class="shrink-0 text-h2 font-extrabold leading-none text-[var(--heading)] lg:mt-4"><span class="sr-only">{{ $bn ? 'নম্বর:' : 'Points:' }} </span>{{ $twenty }}</p>
            </li>
        @endforeach
        <li class="flex items-center gap-4 p-4 lg:block lg:p-5">
            <span class="micro shrink-0" aria-hidden="true">—</span>
            <p class="flex-1 text-small font-semibold text-[var(--heading)] lg:mt-3 lg:min-h-[4.5em]">{{ $bn ? 'চমক' : 'Wow factor' }}</p>
            <p class="hollow shrink-0 text-h2 font-extrabold leading-none lg:mt-4"><span class="sr-only">{{ $bn ? 'নম্বর:' : 'Points:' }} </span>{{ $bn ? '০' : '0' }}</p>
        </li>
    </ol>
</div>
