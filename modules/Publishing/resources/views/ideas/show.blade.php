{{-- /ideas/{slug}: one published, consented idea (spec §5). Sections with no data hide. No votes. --}}
@php
    $t = 'ideaportal::ideas.public.';
    $bn = app()->getLocale() === 'bn';
    $loc = $bn ? 'bn' : 'en';
    $text = fn (...$values) => collect($values)->map(fn ($v) => trim((string) $v))->first(fn ($v) => $v !== '');
    $problem = $text($idea->problem, $sub->answer('problem'), $sub->summary);
    $solution = $text($idea->solution, $sub->answer('solution'));
    $logic = $text($idea->how);
    $sections = [
        ['problem', $problem],
        ['owner', $sub->problem_owner],
        ['idea', $solution],
        ['logic', $logic],
        ['pays', $sub->who_pays],
        ['implementer', $sub->implementer],
    ];
    $sdgTags = collect((array) ($sub->sdg_tags ?? []))->map(fn ($n) => (int) $n)
        ->filter(fn ($n) => config("core.taxonomy.sdgs.$n"))->values();

    // Stage ladder (public stages only); dates come from published_at and real Outcome rows.
    $ladder = ['showcased', 'pitched', 'in_talks', 'piloting', 'implemented'];
    $outcomes = $sub->outcomes->filter(fn ($o) => $o->is_public ?? true);
    $outcomeStage = ['pitched_to' => 'pitched', 'in_talks' => 'in_talks', 'pilot' => 'piloting', 'implemented' => 'implemented'];
    $dates = ['showcased' => $idea->published_at];
    foreach ($outcomes->sortBy('date') as $o) {
        $s = $outcomeStage[$o->type] ?? null;
        if ($s && empty($dates[$s]) && $o->date) {
            $dates[$s] = $o->date;
        }
    }
    $currentIdx = array_search($sub->stage, $ladder, true);
    $steps = collect($ladder)->map(fn ($s) => [
        'label' => __('ideaportal::ideas.stages.'.$s),
        'date' => ! empty($dates[$s]) ? \Illuminate\Support\Carbon::parse($dates[$s])->format('j M Y') : null,
    ])->all();

    $authors = $sub->authors->pluck('name')->filter();
    $author = $authors->isNotEmpty() ? $authors->join(', ') : $sub->lead_name;
    $authoredAt = $sub->submitted_at ?? $sub->created_at;
    $code = $sub->public_code ?: $sub->code;
    $contact = \Illuminate\Support\Facades\Route::has('contact.create') ? route('contact.create') : url('/contact');
@endphp
<x-layouts.public :title="$idea->title" :description="\Illuminate\Support\Str::limit(strip_tags((string) $problem), 155)" og-type="article">
    <x-ui.page-hero :eyebrow="$sub->sectorLabel($loc) ?: __($t.'eyebrow')" :title="$idea->title">
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <x-ui.chip tone="green">{{ __('ideaportal::ideas.stages.'.$sub->stage) }}</x-ui.chip>
            <x-ui.chip tone="ink" :mono="true" lang="en">{{ $code }}</x-ui.chip>
        </div>
        <p class="mt-6"><a href="{{ route('public-ideas.index') }}" class="link">{{ __($t.'back') }} <span aria-hidden="true">→</span></a></p>
    </x-ui.page-hero>

    <x-ui.section tone="mist">
        <div class="grid gap-12 lg:grid-cols-[1fr_20rem]">
            <div class="space-y-10">
                @foreach($sections as [$key, $value])
                    @if(filled($value))
                        <section aria-labelledby="sec-{{ $key }}">
                            <h2 id="sec-{{ $key }}" class="micro">{{ __($t.$key) }}</h2>
                            <div class="measure mt-3 whitespace-pre-line text-[var(--text)]">{{ $value }}</div>
                        </section>
                    @endif
                @endforeach

                @if($sdgTags->isNotEmpty())
                    <section aria-labelledby="sec-sdg">
                        <h2 id="sec-sdg" class="micro">{{ __($t.'sdgs') }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2" role="list">
                            @foreach($sdgTags as $n)
                                <li class="flex items-center gap-2 text-small"><span class="sdg" lang="en"><i aria-hidden="true"></i>SDG {{ $n }}</span><span class="text-[var(--heading)]">{{ config("core.taxonomy.sdgs.$n.$loc") ?? config("core.taxonomy.sdgs.$n.en") }}</span></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="sec-stage">
                    <h2 id="sec-stage" class="micro">{{ __($t.'stage_title') }}</h2>
                    <x-ui.stepper class="mt-6" :steps="$steps" :current="$currentIdx === false ? null : $currentIdx + 1" :label="__($t.'stage_title')" />
                </section>

                @if($outcomes->isNotEmpty())
                    <section aria-labelledby="sec-outcomes">
                        <h2 id="sec-outcomes" class="micro">{{ __($t.'outcomes') }}</h2>
                        <ul class="mt-3 divide-y divide-[var(--border)]" role="list">
                            @foreach($outcomes as $o)
                                <li class="flex flex-wrap items-baseline justify-between gap-2 py-3">
                                    <span>{{ \Modules\IdeaPortal\Models\Outcome::TYPES[$o->type] ?? $o->type }} <strong class="text-[var(--heading)]">{{ $o->counterparty }}</strong>
                                        @if($o->evidence_url)<a href="{{ $o->evidence_url }}" class="link ml-2 text-small" rel="noopener" target="_blank">↗</a>@endif
                                    </span>
                                    @if($o->date)<span class="micro" lang="en">{{ $o->date->format('j M Y') }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside>
                <div class="card p-6 lg:sticky lg:top-28">
                    <p class="micro">{{ __($t.'credit') }}</p>
                    @if($author)<p class="mt-3 text-h3">{{ $author }}</p>@endif
                    @if($sub->institution)<p class="mt-1 text-small text-[var(--muted)]">{{ $sub->institution }}</p>@endif
                    <dl class="mt-5 space-y-3 text-small">
                        @if($authoredAt)
                            <div><dt class="text-[var(--muted)]">{{ __($t.'authored') }}</dt><dd class="font-mono text-[var(--heading)]" lang="en">{{ \Illuminate\Support\Carbon::parse($authoredAt)->format('j M Y') }}</dd></div>
                        @endif
                        <div><dt class="text-[var(--muted)]">{{ __($t.'id') }}</dt><dd class="font-mono text-[var(--heading)]" lang="en">{{ $code }}</dd></div>
                    </dl>
                    <p class="mt-5"><a href="{{ localized_route('ideas.verify') }}" class="link">{{ __($t.'verify') }} <span aria-hidden="true">→</span></a></p>
                </div>
            </aside>
        </div>
    </x-ui.section>

    <x-ui.section tone="paper" :title="__($t.'cta_title')" :lead="__($t.'cta_body')">
        <x-ui.button :href="$contact">{{ __($t.'cta') }}</x-ui.button>
    </x-ui.section>
</x-layouts.public>
