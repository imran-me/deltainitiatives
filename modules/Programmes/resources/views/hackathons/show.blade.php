{{-- /hackathons/{slug} (spec §5, WP7). Problem · owner (signed only) · who can enter · scoring (Wow 0) · outcome · timeline · register. --}}
@php
    $bn = app()->getLocale() === 'bn';
    $problem = $challenge->problem();
    $outcome = $challenge->outcome();
    $owner = $challenge->problemOwner;
    $criteria = \Modules\IdeaPortal\Models\IdeaScore::CRITERIA;
    $criteriaBn = [
        'real_problem' => 'সমস্যাটি কি বাস্তব ও প্রায়ই ঘটে?',
        'who_pays' => 'কে টাকা দেবে বা উপকৃত হবে?',
        'buildable' => 'আজ যা আছে তা দিয়ে কি বানানো যায়?',
        'implementer' => 'কে বাস্তবায়ন করবে?',
        'change' => 'কাজ করলে কী বদলাবে?',
    ];
    $max = \Modules\IdeaPortal\Models\IdeaScore::CRITERION_MAX;
    $register = $next && $next->acceptsRegistrations() ? route('events.show', $next).'#register' : null;
    $timeline = $events->map(fn ($e) => [
        'label' => $e->title,
        'caption' => $e->whereLabel(),
        'date' => $e->dateLabel(),
    ])->all();
    $current = $next ? $events->search(fn ($e) => $e->is($next)) + 1 : null;
@endphp
<x-layouts.public :title="$challenge->name" :description="$problem ?: $challenge->summary">

    <x-ui.page-hero
        :eyebrow="$bn ? 'হ্যাকাথন চ্যালেঞ্জ' : 'Hackathon challenge'"
        :title="$challenge->name"
        :lead="$challenge->summary"
        :ctas="$register ? [['label' => $bn ? 'দল নিবন্ধন করুন' : 'Register your team', 'href' => $register]] : []" />

    @if($problem)
        <x-ui.section tone="navy" id="problem" :eyebrow="$bn ? 'সমস্যা' : 'The problem'">
            <p class="max-w-4xl text-h2">{{ $problem }}</p>
            @if($owner)
                <p class="micro mt-6">{{ $bn ? 'সমস্যার মালিক' : 'Problem owner' }}: <span class="text-paper">{{ $owner->name }}</span></p>
            @endif
        </x-ui.section>
    @endif

    @if(filled($challenge->body))
        <x-ui.section id="who-can-enter" :eyebrow="$bn ? 'অংশগ্রহণ' : 'Who can enter'">
            <div class="prose-delta measure">{!! \Illuminate\Support\Str::markdown(e($challenge->body)) !!}</div>
        </x-ui.section>
    @else
        {{-- OWNER: eligibility ("Who can enter") goes in the challenge body field in admin. --}}
    @endif

    <x-ui.section tone="mist" id="scoring" :eyebrow="$bn ? 'স্কোরিং' : 'Scoring'"
        :title="$bn ? 'রিয়েল-প্রবলেম টেস্ট' : 'The Real-Problem Test'"
        :lead="$bn ? 'পাঁচটি প্রশ্ন, প্রতিটি ২০ পয়েন্ট।' : 'Five questions, 20 points each.'">
        <ol class="card divide-y divide-[var(--border)]" role="list">
            @foreach($criteria as $key => $question)
                <li class="flex items-baseline justify-between gap-6 p-5">
                    <span><span class="micro mr-3" lang="en">{{ sprintf('%02d', $loop->iteration) }}</span>{{ $bn ? ($criteriaBn[$key] ?? $question) : $question }}</span>
                    <span class="font-mono text-small font-semibold" lang="en">{{ $max }}</span>
                </li>
            @endforeach
            <li class="flex items-baseline justify-between gap-6 p-5 font-bold">
                <span>{{ $bn ? 'চমক' : 'Wow factor' }}</span>
                <span class="font-mono" lang="en">0 {{ $bn ? 'পয়েন্ট' : 'points' }}</span>
            </li>
        </ol>
    </x-ui.section>

    @if($outcome)
        <x-ui.section id="outcome" :eyebrow="$bn ? 'ফলাফল' : 'Outcome'"
            :title="$challenge->status === 'closed' ? ($bn ? 'এরপর কী হলো' : 'What happened next') : ($bn ? 'জিতলে কী হয়' : 'What winning means')">
            <p class="lead measure">{{ $outcome }}</p>
        </x-ui.section>
    @endif

    @if($timeline)
        <x-ui.section :tone="$outcome ? 'mist' : 'paper'" id="timeline" :eyebrow="$bn ? 'সময়সূচি' : 'Timeline'" :title="$bn ? 'তারিখগুলো' : 'Key dates'">
            <x-ui.stepper :steps="$timeline" :current="$current" :label="$bn ? 'চ্যালেঞ্জের সময়সূচি' : 'Challenge timeline'" />
            @if($register)
                <div class="btns mt-10">
                    <x-ui.button :href="$register">{{ $bn ? 'দল নিবন্ধন করুন' : 'Register your team' }}</x-ui.button>
                </div>
            @endif
        </x-ui.section>
    @endif
</x-layouts.public>
