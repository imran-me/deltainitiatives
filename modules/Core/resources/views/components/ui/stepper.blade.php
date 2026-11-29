{{--
    <x-ui.stepper :steps="[['label' => 'Submit', 'caption' => 'Tell us the problem and who pays.', 'date' => null], ...]" :current="2" />
    The one process diagram (home "How it works" and idea stage). Props:
      steps: array of strings or ['label', 'caption'?, 'date'?] arrays.
      current: 1-based index of the current step (null = plain process, no state).
      strip: bool, show the five-square stage strip (x-ui.px-strip) filled to each step's own index.
      legend: optional one-line caption under the list (e.g. "The same five squares sit on every idea.").
    Renders <ol> with aria-current="step"; numbered 01..N in mono.
--}}
@props(['steps' => [], 'current' => null, 'label' => null, 'strip' => false, 'legend' => null])
@php
    $items = collect($steps)->values()->map(fn ($s) => is_array($s) ? $s + ['label' => '', 'caption' => null, 'date' => null] : ['label' => (string) $s, 'caption' => null, 'date' => null]);
    $count = max($items->count(), 1);
@endphp
<ol {{ $attributes->merge(['class' => 'grid gap-6 md:grid-cols-[repeat(var(--n),minmax(0,1fr))] md:gap-4']) }} style="--n: {{ $count }}" @if($label) aria-label="{{ $label }}" @endif>
    @foreach($items as $i => $step)
        @php
            $n = $i + 1;
            $done = $current !== null && $n < $current;
            $isCurrent = $current !== null && $n === (int) $current;
        @endphp
        <li class="relative flex gap-4 md:block" @if($isCurrent) aria-current="step" @endif>
            <div class="flex items-center gap-3 md:mb-4">
                <span @class([
                    'grid size-11 shrink-0 place-items-center rounded-full border font-mono text-small font-semibold',
                    'stepper-dot-done' => $done || $isCurrent,
                    'border-[var(--border)] bg-[var(--surface)] text-[var(--heading)]' => ! ($done || $isCurrent),
                ]) aria-hidden="true">{{ str_pad((string) $n, 2, '0', STR_PAD_LEFT) }}</span>
                @unless($loop->last)
                    <span class="stepper-line hidden h-px flex-1 md:block" aria-hidden="true"></span>
                @endunless
            </div>
            <div>
                @if($strip)
                    <x-ui.px-strip :fill="min($n, 5)" class="mb-2" />
                @endif
                <p class="font-bold text-[var(--heading)]"><span class="sr-only">{{ app()->getLocale() === 'bn' ? 'ধাপ' : 'Step' }} {{ $n }}: </span>{{ $step['label'] }}@if($isCurrent)<span class="sr-only"> ({{ app()->getLocale() === 'bn' ? 'বর্তমান' : 'current' }})</span>@endif</p>
                @if($step['caption'])
                    <p class="mt-1 text-small text-[var(--muted)]">{{ $step['caption'] }}</p>
                @endif
                @if($step['date'])
                    <p class="micro mt-1" lang="en">{{ $step['date'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
@if($legend)
    <p class="micro mt-6">{{ $legend }}</p>
@endif
