{{-- /people. Real, published people only: demo/sample profiles are never shown. Sections with no rows hide. --}}
@php
    $real = fn ($rows) => collect($rows)->reject(fn ($p) => (bool) ($p->is_demo ?? false))->values();
    $team = $real($team);
    $board = $real($board);
    $contributors = $real(collect($leaderboard)->pluck('person'));
@endphp
<x-layouts.public title="People" description="The team, contributors and board of Delta Initiatives.">
    <x-page-hero eyebrow="People" title="The people who make it move." intro="Founded in 2026 by Md Imran Hossain. Headquartered in Uttara Sector 10, Dhaka." />

    @foreach([['Team', 'Leadership', $team, 'paper'], ['Contributors', 'Ideas credited', $contributors, 'mist'], ['Board', 'Governance', $board, 'paper']] as [$heading, $eyebrow, $rows, $tone])
        @if($rows->isNotEmpty())
            <x-ui.section :tone="$tone" :eyebrow="$eyebrow" :title="$heading">
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($rows as $i => $person)
                        <li>
                            <a href="{{ route('people.show', $person) }}" class="card flex h-full flex-col gap-3 p-5 hover:border-[var(--heading)]">
                                <x-publishing::avatar :person="$person" :i="$i" />
                                <span class="font-semibold text-[var(--heading)]">{{ $person->loc('name') }}</span>
                                @if($person->role)<span class="text-sm text-[var(--muted)]">{{ $person->loc('role') }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-ui.section>
        @endif
    @endforeach

    @if($team->isEmpty() && $contributors->isEmpty() && $board->isEmpty())
        <x-ui.section>
            <x-ui.empty-state title="Profiles are being prepared." body="The team page goes live once each person has approved their profile." />
        </x-ui.section>
    @endif
</x-layouts.public>
