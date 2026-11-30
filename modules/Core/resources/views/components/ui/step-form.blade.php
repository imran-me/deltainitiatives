{{--
    <x-ui.step-form :action="route('ideas.store')" :total="8" label="Submit an idea">
        <x-ui.step-form.step ...> is NOT required: mark each screen with <fieldset data-step> inside the slot.
    </x-ui.step-form>
    One question per screen, progress "03 / 08", Back keeps data (all fields live in one <form>; JS only hides fieldsets).
    Without JS every step shows as one long form, so it always works.
    Props: action, method (default POST), total (number of steps), label (accessible form name), submit (final button label),
           files (bool: multipart). Slot "footer" renders under the final submit (e.g. the receipt reassurance line).
    Step progress is announced via aria-live="polite" ("Step 3 of 8").
--}}
@props(['action', 'method' => 'POST', 'total' => 1, 'label' => null, 'submit' => null, 'files' => false])
@php
    $bn = app()->getLocale() === 'bn';
@endphp
<form action="{{ $action }}" method="{{ strtoupper($method) === 'GET' ? 'GET' : 'POST' }}" @if($files) enctype="multipart/form-data" @endif data-step-form data-total="{{ (int) $total }}" @if($label) aria-label="{{ $label }}" @endif {{ $attributes->merge(['class' => 'space-y-8']) }} novalidate>
    @if(strtoupper($method) !== 'GET')
        @csrf
        @if(! in_array(strtoupper($method), ['GET', 'POST'], true)) @method($method) @endif
    @endif
    <div class="flex items-center justify-between gap-4" data-step-progress hidden>
        <p class="micro" lang="en"><span data-step-current>01</span> / {{ str_pad((string) (int) $total, 2, '0', STR_PAD_LEFT) }}</p>
        <div class="h-1 flex-1 overflow-hidden rounded-full bg-[var(--border)]" aria-hidden="true"><div class="h-full w-0 bg-[var(--proof-rule)] transition-[width] duration-[var(--duration-card)]" data-step-bar></div></div>
    </div>
    <p class="sr-only" aria-live="polite" data-step-live></p>

    {{ $slot }}

    <div class="flex flex-wrap items-center gap-3 border-t border-[var(--border)] pt-6">
        <button type="button" class="btn btn-secondary" data-step-back hidden>{{ $bn ? 'পেছনে' : 'Back' }}</button>
        <button type="button" class="btn btn-primary" data-step-next hidden>{{ $bn ? 'পরের ধাপ' : 'Next' }}</button>
        <button type="submit" class="btn btn-primary" data-step-submit>{{ $submit ?? ($bn ? 'জমা দিন' : 'Submit') }}</button>
    </div>
    @isset($footer)
        <div class="text-small text-[var(--muted)]">{{ $footer }}</div>
    @endisset
</form>
