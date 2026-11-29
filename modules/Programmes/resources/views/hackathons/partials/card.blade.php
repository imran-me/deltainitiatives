{{-- One hackathon challenge in a list. Vars: $challenge (Programme, type=hackathon), $showOutcome (bool). --}}
@php
    $bn = app()->getLocale() === 'bn';
    $statusLabel = [
        'announced' => $bn ? 'ঘোষিত' : 'Announced',
        'open' => $bn ? 'চলমান' : 'Open',
        'judging' => $bn ? 'বিচার চলছে' : 'Judging',
        'closed' => $bn ? 'শেষ' : 'Closed',
    ][$challenge->status] ?? $challenge->status;
    $outcome = $challenge->outcome();
    $owner = $challenge->problemOwner;
    $last = $challenge->events->last();
@endphp
<li class="card flex flex-col p-6 md:p-8">
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.chip :tone="$challenge->status === 'closed' ? 'ink' : 'signal'" :mono="true">{{ $statusLabel }}</x-ui.chip>
        @if($last)
            <span class="micro" lang="en">{{ $last->localStart()->format('M Y') }}</span>
        @endif
    </div>
    <{{ $heading ?? 'h3' }} class="mt-4 text-h3">
        <a class="link" href="{{ route('hackathons.show', $challenge->slug) }}">{{ $challenge->name }}</a>
    </{{ $heading ?? 'h3' }}>
    @if($challenge->problem())
        <p class="mt-3 text-[var(--muted)]">{{ $challenge->problem() }}</p>
    @endif
    @if($owner)
        <p class="micro mt-4">{{ $bn ? 'সমস্যার মালিক' : 'Problem owner' }}: {{ $owner->name }}</p>
    @endif
    @if(! empty($showOutcome))
        <div class="mt-5 border-t border-[var(--border)] pt-4">
            <p class="micro">{{ $bn ? 'এরপর কী হলো' : 'What happened next' }}</p>
            @if($outcome)
                <p class="mt-2">{{ $outcome }}</p>
            @else
                {{-- OWNER: add the real outcome for this challenge in admin (outcome_en / outcome_bn). --}}
                <p class="mt-2 text-[var(--muted)]">{{ $bn ? 'ফলাফল শীঘ্রই প্রকাশ হবে।' : 'Outcome to be published.' }}</p>
            @endif
        </div>
    @endif
</li>
